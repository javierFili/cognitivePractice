<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;

/** Partial credit: (correct selected − wrong selected) / total correct, floored at 0. Correct only if exact. */
class MultipleChoiceEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $choices = $response['choices'] ?? null;
        if (! $this->isList($choices) || $choices === []) {
            return ['Selecciona al menos una opción.'];
        }
        foreach ($choices as $choice) {
            if (! is_string($choice) || $definition->option($choice) === null) {
                return ['Hay una opción no válida.'];
            }
        }

        return [];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $selected = array_values(array_unique(array_map('strval', $response['choices'] ?? [])));
        $correct = $definition->correctOptionKeys();
        $hits = count(array_intersect($selected, $correct));
        $wrong = array_values(array_diff($selected, $correct));
        $score = max(0, $hits - count($wrong)) / max(1, count($correct));
        $tag = $wrong ? ($definition->option($wrong[0])['mistake_tag'] ?? 'wrong_choice') : 'missing_choice';

        $result = EvaluationResult::fromScore($score, ['selected' => $selected, 'correct' => $correct], $tag);
        $exact = count($wrong) === 0 && $hits === count($correct);

        return new EvaluationResult($exact, $result->score, $result->status, $result->details, $exact ? null : $tag);
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $errors = $this->validateOptions($definition, 2, null);
        if (count($definition->correctOptionKeys()) === count($definition->options)) {
            $errors[] = 'Al menos una opción debe ser incorrecta.';
        }

        return $errors;
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['choices' => $definition->correctOptionKeys()];
    }
}
