<?php

namespace App\Domain\Adaptive\Data;

/**
 * One graded attempt as seen by adaptive-v2. Built from the database by SkillStateService (or by hand in
 * tests); the calculator is a pure function of a list of these, ordered from most recent to oldest.
 */
final readonly class AttemptEvidence
{
    public function __construct(
        public float $score,
        public int $difficulty,
        public int $hintsUsed = 0,
        public bool $revealed = false,
        public bool $guided = false,
        /** First attempt of this exercise by the user. */
        public bool $firstTime = true,
        /** First attempt of this exercise's family (or of the exercise, when it has no family). */
        public bool $newFamily = true,
        /** Answered ≥ 7 days after the previous practice of its topic (a retention probe). */
        public bool $retention = false,
        public ?int $sessionId = null,
        public ?float $timeRatio = null,
        public ?string $errorCategory = null,
        /** Attempt is at the current recommended difficulty and after the last difficulty change. */
        public bool $atCurrentLevel = true,
        public int $timestamp = 0,
        /** v1.2: task format (null for content without one: transfer by format is then not measured). */
        public ?string $format = null,
        /** First attempts in a format the user had practised fewer than `transfer.new_format_below` times. */
        public bool $newFormat = false,
        /** Rubric of the written explanation, 0–2 (null when none was asked or scored). */
        public ?int $explanationScore = null,
        /** 1.0 for the primary skill; the secondary weight (0.4 by default) when the exercise integrates this skill. */
        public float $weight = 1.0,
        /** Answered as a transfer probe (scheduled exercise of another format). */
        public bool $probe = false,
        /** Open response graded partly by guided self-assessment: weighs `transfer.explanation_weight` in I1 (D25). */
        public bool $selfAssessed = false,
    ) {}

    public function primary(): bool
    {
        return $this->weight >= 1.0;
    }

    public function independent(): bool
    {
        return $this->hintsUsed === 0 && ! $this->revealed && ! $this->guided;
    }

    public function correct(): bool
    {
        return $this->score >= 0.8;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
