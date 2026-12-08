<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;

class ChoiceEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $choice = $response['choice'] ?? null;

        return is_string($choice) && $definition->option($choice) !== null ? [] : ['Selecciona una opción válida.'];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $option = $definition->option((string) ($response['choice'] ?? ''));
        $correct = $option !== null && $option['correct'];

        return EvaluationResult::fromScore(
            $correct ? 1.0 : 0.0,
            ['selected' => $option['key'] ?? null, 'correct' => $definition->correctOptionKeys()],
            $option['mistake_tag'] ?? 'wrong_choice',
            $option['feedback'] ?? null,
        );
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        return $this->validateOptions($definition, 1, 1);
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['choice' => $definition->correctOptionKeys()[0] ?? null];
    }
}
