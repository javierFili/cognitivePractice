<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;

class MatchingEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $pairs = $response['pairs'] ?? null;
        if (! is_array($pairs)) {
            return ['Relaciona los elementos.'];
        }
        $left = array_column($definition->payload['left'] ?? [], 'id');
        $right = array_column($definition->payload['right'] ?? [], 'id');
        foreach ($pairs as $l => $r) {
            if (! in_array((string) $l, $left, true) || ! in_array($r, $right, true)) {
                return ['Hay una relación no válida.'];
            }
        }

        return count($pairs) === count($left) ? [] : ['Relaciona todos los elementos.'];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $expected = $definition->answerKey['pairs'];
        $given = $response['pairs'] ?? [];
        $hits = 0;
        foreach ($expected as $l => $r) {
            if (($given[$l] ?? null) === $r) {
                $hits++;
            }
        }

        return EvaluationResult::fromScore($hits / max(1, count($expected)), ['expected' => $expected], 'mismatched_pair');
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $left = array_column($definition->payload['left'] ?? [], 'id');
        $right = array_column($definition->payload['right'] ?? [], 'id');
        $pairs = $definition->answerKey['pairs'] ?? null;
        if (count($left) < 2 || count($right) < count($left) || ! is_array($pairs)) {
            return ['Matching necesita ≥ 2 elementos a la izquierda, al menos tantos a la derecha y answer_key.pairs.'];
        }
        if (array_diff($left, array_map('strval', array_keys($pairs))) || array_diff(array_values($pairs), $right)) {
            return ['answer_key.pairs debe cubrir todos los ids de la izquierda con ids válidos de la derecha.'];
        }
        if (count(array_unique($left)) !== count($left) || count(array_unique($right)) !== count($right)) {
            return ['Los ids deben ser únicos.'];
        }

        return [];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['pairs' => $definition->answerKey['pairs'] ?? []];
    }
}
