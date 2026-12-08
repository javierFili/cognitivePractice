<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\Normalizer;

class NumericEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $value = $response['value'] ?? null;
        if (is_string($value) && mb_strlen($value) > 40) {
            return ['Respuesta demasiado larga.'];
        }

        return Normalizer::number($value) === null ? ['Escribe un número (se aceptan fracciones como 3/4).'] : [];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $expected = (float) $definition->answerKey['value'];
        $tolerance = (float) ($definition->answerKey['tolerance'] ?? 0.0001);
        $given = Normalizer::number($response['value'] ?? null);
        $correct = $given !== null && abs($given - $expected) <= $tolerance + 1e-12;

        $tag = 'numeric_wrong';
        if ($given !== null && ! $correct) {
            $tag = match (true) {
                abs($given + $expected) <= $tolerance => 'sign_error',
                $expected != 0.0 && (abs($given / $expected - 100) < 1e-6 || abs($given / $expected - 0.01) < 1e-6) => 'percent_scale_error',
                $expected != 0.0 && (abs($given / $expected - 10) < 1e-6 || abs($given / $expected - 0.1) < 1e-6) => 'order_of_magnitude_error',
                default => 'numeric_wrong',
            };
        }

        return EvaluationResult::fromScore($correct ? 1.0 : 0.0, ['expected' => $expected, 'given' => $given], $tag);
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $errors = [];
        if (! is_numeric($definition->answerKey['value'] ?? null)) {
            $errors[] = 'answer_key.value debe ser numérico.';
        }
        $tolerance = $definition->answerKey['tolerance'] ?? 0;
        if (! is_numeric($tolerance) || $tolerance < 0 || $tolerance > 1) {
            $errors[] = 'answer_key.tolerance debe estar entre 0 y 1.';
        }

        return $errors;
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['value' => (string) $definition->answerKey['value']];
    }
}
