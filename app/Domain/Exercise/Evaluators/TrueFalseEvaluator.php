<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;

class TrueFalseEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        return is_bool($response['value'] ?? null) ? [] : ['Elige verdadero o falso.'];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $expected = (bool) $definition->answerKey['value'];
        $given = $response['value'] ?? null;

        return EvaluationResult::fromScore($given === $expected ? 1.0 : 0.0, ['expected' => $expected], $expected ? 'judged_true_as_false' : 'judged_false_as_true');
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        return is_bool($definition->answerKey['value'] ?? null) ? [] : ['answer_key.value debe ser booleano.'];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['value' => (bool) ($definition->answerKey['value'] ?? false)];
    }
}
