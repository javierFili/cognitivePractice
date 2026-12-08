<?php

namespace App\Domain\Exercise\Data;

final readonly class EvaluationResult
{
    public const GRADED = 'graded';

    public const NEEDS_REVIEW = 'needs_review';

    /**
     * @param  array  $details  per-part breakdown shown to the user after answering
     */
    public function __construct(
        public ?bool $isCorrect,
        public float $score,
        public string $status,
        public array $details = [],
        public ?string $mistakeTag = null,
        public ?string $feedback = null,
    ) {}

    public static function fromScore(float $score, array $details = [], ?string $mistakeTag = null, ?string $feedback = null, float $passAt = 1.0): self
    {
        $score = max(0.0, min(1.0, round($score, 4)));

        return new self($score >= $passAt - 1e-9, $score, self::GRADED, $details, $score >= $passAt - 1e-9 ? null : $mistakeTag, $feedback);
    }
}
