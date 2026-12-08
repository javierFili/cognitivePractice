<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\Normalizer;

class SequenceEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $values = $response['values'] ?? null;
        $expected = count($definition->answerKey['values'] ?? []);

        return $this->isList($values) && count($values) === $expected ? [] : ["Completa los {$expected} huecos."];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $expected = $definition->answerKey['values'];
        $given = array_values($response['values'] ?? []);
        $score = $this->positionalScore($expected, $given, fn ($a, $b) => self::same($a, $b));

        return EvaluationResult::fromScore($score, ['expected' => $expected], 'sequence_rule_misread');
    }

    public static function same(mixed $expected, mixed $given): bool
    {
        $ne = Normalizer::number(is_scalar($expected) ? (string) $expected : null);
        $ng = Normalizer::number(is_scalar($given) ? (string) $given : null);
        if ($ne !== null && $ng !== null) {
            return abs($ne - $ng) < 1e-9;
        }

        return Normalizer::token($expected) === Normalizer::token($given) && Normalizer::token($given) !== '';
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $sequence = $definition->payload['sequence'] ?? null;
        $values = $definition->answerKey['values'] ?? null;
        if (! $this->isList($sequence) || ! $this->isList($values)) {
            return ['payload.sequence y answer_key.values deben ser listas.'];
        }
        $blanks = count(array_filter($sequence, fn ($v) => $v === null));

        return $blanks === count($values) && $blanks > 0 ? [] : ['El número de huecos (null) debe coincidir con answer_key.values.'];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['values' => array_map('strval', $definition->answerKey['values'] ?? [])];
    }
}
