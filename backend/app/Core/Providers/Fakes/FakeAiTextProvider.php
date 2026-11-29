<?php

namespace App\Core\Providers\Fakes;

use App\Core\Contracts\Ai\AiReply;
use App\Core\Contracts\AiTextProvider;
use Closure;

/**
 * Scripted text model for development and tests. Each call returns the next scripted reply (an
 * AiReply, or a closure that receives the conversation so far). With no script it says it is
 * not connected. Every call is recorded.
 */
final class FakeAiTextProvider implements AiTextProvider
{
    /** @var list<AiReply|Closure(string, list<array<string, mixed>>, list<array<string, mixed>>): AiReply> */
    private array $script = [];

    /** @var list<array{system: string, messages: list<array<string, mixed>>, tools: list<string>}> */
    public array $calls = [];

    public function name(): string
    {
        return 'fake_text';
    }

    public function model(): string
    {
        return 'fake';
    }

    public function isReal(): bool
    {
        return false;
    }

    /** @param AiReply|Closure(string, list<array<string, mixed>>, list<array<string, mixed>>): AiReply ...$replies */
    public function script(AiReply|Closure ...$replies): self
    {
        array_push($this->script, ...$replies);

        return $this;
    }

    /**
     * A reply that calls one tool.
     *
     * @param  array<string, mixed>  $input
     */
    public static function tool(string $name, array $input = [], string $id = ''): AiReply
    {
        return new AiReply('', [['id' => $id !== '' ? $id : 'call_'.$name, 'name' => $name, 'input' => $input]], null, 100, 20, 'tool_use');
    }

    public static function say(string $text): AiReply
    {
        return new AiReply($text, [], null, 200, 60);
    }

    public function chat(string $system, array $messages, array $tools = []): AiReply
    {
        $this->calls[] = ['system' => $system, 'messages' => $messages, 'tools' => array_column($tools, 'name')];
        $next = array_shift($this->script);
        if ($next === null) {
            return self::say('The assistant is not connected to a language model in this environment.');
        }

        return $next instanceof Closure ? $next($system, $messages, $tools) : $next;
    }
}
