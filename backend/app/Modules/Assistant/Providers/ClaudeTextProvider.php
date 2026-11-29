<?php

namespace App\Modules\Assistant\Providers;

use Anthropic\Client;
use Anthropic\Messages\ToolUseBlock;
use App\Core\Contracts\Ai\AiReply;
use App\Core\Contracts\AiTextProvider;

/**
 * Claude through the official Anthropic PHP SDK (ADR-017), with function calling. Called only from
 * the queued `AnswerQuestion` job, never inside a web request (rule 9). The key stays on the server.
 */
final class ClaudeTextProvider implements AiTextProvider
{
    private ?Client $client = null;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $modelId,
        private readonly int $maxTokens = 4000,
    ) {}

    public function name(): string
    {
        return 'anthropic';
    }

    public function model(): string
    {
        return $this->modelId;
    }

    public function isReal(): bool
    {
        return true;
    }

    public function chat(string $system, array $messages, array $tools = []): AiReply
    {
        $this->client ??= new Client(apiKey: $this->apiKey);

        $message = $this->client->messages->create(
            model: $this->modelId,
            maxTokens: $this->maxTokens,
            // The system prompt is the same for a salon all day, so it is cached.
            system: [['type' => 'text', 'text' => $system, 'cacheControl' => ['type' => 'ephemeral']]],
            tools: array_map(fn (array $t) => ['name' => $t['name'], 'description' => $t['description'], 'inputSchema' => $t['input_schema']], $tools) ?: null,
            messages: array_map(fn (array $m) => $this->toClaude($m), $messages),
        );

        $text = '';
        $calls = [];
        foreach ($message->content as $block) {
            if ($block instanceof ToolUseBlock) {
                $calls[] = ['id' => $block->id, 'name' => $block->name, 'input' => (array) $block->input];
            } elseif ($block->type === 'text') {
                $text .= $block->text;
            }
        }

        return new AiReply(
            text: trim($text),
            toolCalls: $calls,
            raw: $message->content,
            tokensIn: $message->usage->inputTokens + (int) $message->usage->cacheReadInputTokens + (int) $message->usage->cacheCreationInputTokens,
            tokensOut: $message->usage->outputTokens,
            stopReason: (string) $message->stopReason,
        );
    }

    /**
     * @param  array<string, mixed>  $m
     * @return array<string, mixed>
     */
    private function toClaude(array $m): array
    {
        return match ($m['role']) {
            // Within one answer, the model's own content (incl. thinking) goes back unchanged.
            'assistant' => ['role' => 'assistant', 'content' => $m['raw'] ?? (string) $m['content']],
            'tool' => ['role' => 'user', 'content' => array_map(fn (array $r) => [
                'type' => 'tool_result', 'toolUseID' => $r['id'], 'content' => $r['content'], 'isError' => (bool) ($r['is_error'] ?? false),
            ], $m['results'])],
            default => ['role' => 'user', 'content' => (string) $m['content']],
        };
    }
}
