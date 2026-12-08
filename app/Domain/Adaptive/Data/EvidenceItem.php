<?php

namespace App\Domain\Adaptive\Data;

final readonly class EvidenceItem
{
    public function __construct(
        public float $score,
        public int $difficulty,
        public int $hintsUsed = 0,
        public bool $revealed = false,
        public bool $firstTime = true,
        public ?int $sessionId = null,
        public bool $atCurrentLevel = true,
        public ?float $timeRatio = null,
    ) {}

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
