<?php

namespace App\Domain\Adaptive\Data;

final readonly class MasteryEstimate
{
    public function __construct(
        public float $mastery,
        public float $prior,
        public int $evidence,
        public int $sessions,
        public ?float $accuracyRecent,
        public float $hintRate,
        public int $transferCorrect,
        public int $atLevel,
        public int $sessionsAtLevel,
        public ?float $accuracyAtLevelRecent,
        public ?float $medianTimeRatio,
    ) {}

    public function toArray(): array
    {
        return array_map(fn ($v) => is_float($v) ? round($v, 4) : $v, get_object_vars($this));
    }
}
