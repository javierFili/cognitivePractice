<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;

class OrderingEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $order = $response['order'] ?? null;
        $ids = array_column($definition->payload['items'] ?? [], 'id');
        if (! $this->isList($order)) {
            return ['Ordena los elementos.'];
        }
        $sortedGiven = $order;
        $sortedIds = $ids;
        sort($sortedGiven);
        sort($sortedIds);

        return $sortedGiven === $sortedIds ? [] : ['El orden debe incluir cada elemento una vez.'];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $expected = $definition->answerKey['order'];
        $score = $this->positionalScore($expected, array_values($response['order'] ?? []), fn ($a, $b) => $a === $b);

        return EvaluationResult::fromScore($score, ['expected' => $expected], 'wrong_order');
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $ids = array_column($definition->payload['items'] ?? [], 'id');
        $order = $definition->answerKey['order'] ?? null;
        if (count($ids) < 3 || count($ids) > 12) {
            return ['Ordenar necesita entre 3 y 12 elementos.'];
        }
        if (! $this->isList($order)) {
            return ['answer_key.order debe ser una lista.'];
        }
        $a = $ids;
        $b = $order;
        sort($a);
        sort($b);

        return $a === $b && count(array_unique($ids)) === count($ids) ? [] : ['answer_key.order debe contener exactamente los ids de payload.items.'];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['order' => $definition->answerKey['order'] ?? []];
    }
}
