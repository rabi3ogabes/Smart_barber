<?php

namespace App\Core\Contracts;

use App\Core\Contracts\Ai\AiReply;

/**
 * Text model with function calling, for the business assistant (ADR-017). It chooses tools and
 * writes explanations; it never produces business numbers itself (rule 10) — the caller checks
 * every number in the final text against the tool results.
 *
 * Messages are provider-neutral:
 * - `['role' => 'user', 'content' => string]`
 * - `['role' => 'assistant', 'content' => string, 'tool_calls' => list<array{id, name, input}>, 'raw' => mixed]`
 *   (`raw` is the provider's own reply, passed back unchanged within one answer)
 * - `['role' => 'tool', 'results' => list<array{id: string, content: string, is_error?: bool}>]`
 *
 * Tools: `list<array{name: string, description: string, input_schema: array<string, mixed>}>`.
 */
interface AiTextProvider
{
    public function name(): string;

    public function model(): string;

    /** False for the development fake, so production never answers with it. */
    public function isReal(): bool;

    /**
     * @param  list<array<string, mixed>>  $messages
     * @param  list<array{name: string, description: string, input_schema: array<string, mixed>}>  $tools
     */
    public function chat(string $system, array $messages, array $tools = []): AiReply;
}
