<?php

namespace App\Domain\AI\Data;

final readonly class AIResponse
{
    public function __construct(
        public string $text,
        public string $provider,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
        public int $latencyMs,
        public ?string $stopReason = null,
        public bool $refused = false,
    ) {}
}
