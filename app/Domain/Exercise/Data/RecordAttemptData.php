<?php

namespace App\Domain\Exercise\Data;

use App\Models\AssessmentAttempt;
use App\Models\Exercise;
use App\Models\ExerciseVersion;
use App\Models\SessionItem;
use Carbon\CarbonInterface;

final readonly class RecordAttemptData
{
    public function __construct(
        public string $uuid,
        public Exercise $exercise,
        public ExerciseVersion $version,
        public array $response,
        public string $mode = 'practice',
        public ?SessionItem $sessionItem = null,
        public ?AssessmentAttempt $assessmentAttempt = null,
        public ?int $clientResponseMs = null,
        public ?int $clientActiveMs = null,
        public ?CarbonInterface $submittedAt = null,
        public string $source = 'online',
        public ?string $selfExplanation = null,
        public bool $notesUsed = false,
    ) {}
}
