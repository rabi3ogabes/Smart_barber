<?php

namespace App\Core\Contracts\Ai;

/**
 * One model turn: its text, the tools it wants called, and its raw content (to send back
 * unchanged while the same answer continues).
 */
final class AiReply
{
    /**
     * @param  list<array{id: string, name: string, input: array<string, mixed>}>  $toolCalls
     */
    public function __construct(
        public readonly string $text,
        public readonly array $toolCalls = [],
        public readonly mixed $raw = null,
        public readonly int $tokensIn = 0,
        public readonly int $tokensOut = 0,
        public readonly string $stopReason = 'end_turn',
    ) {}

    public function wantsTools(): bool
    {
        return $this->toolCalls !== [];
    }
}
