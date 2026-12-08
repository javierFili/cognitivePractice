<?php

namespace App\Domain\Exercise\Contracts;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;

interface ExerciseEvaluator
{
    /** Bump when grading behaviour changes; stored with every attempt for reproducibility. */
    public function version(): string;

    /** Validates the user response shape. @return list<string> errors */
    public function validateResponse(ExerciseDefinition $definition, array $response): array;

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult;

    /** Structural validation of an exercise definition. @return list<string> errors */
    public function validateDefinition(ExerciseDefinition $definition): array;

    /** Canonical correct response (used for self-checks and to show the solution after answering). */
    public function correctResponse(ExerciseDefinition $definition): array;
}
