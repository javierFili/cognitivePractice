<?php

namespace App\Domain\AI\Data;

final readonly class AIRequest
{
    /** @param list<array{role: 'user'|'assistant', content: string}> $messages */
    public function __construct(
        public string $system,
        public array $messages,
        public string $kind,
        public int $maxTokens = 2000,
    ) {}
}
