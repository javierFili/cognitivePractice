<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\ExerciseType;
use App\Domain\Exercise\Normalizer;

/** memory_recall (ordered or not) and reverse_sequence (always ordered). */
class RecallEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $items = $response['items'] ?? null;

        return $this->isList($items) && count($items) <= 20 ? [] : ['Escribe los elementos que recuerdes.'];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $expected = array_map(fn ($v) => Normalizer::token($v), $definition->answerKey['items']);
        $given = array_values(array_filter(array_map(fn ($v) => Normalizer::token($v), $response['items'] ?? []), fn ($v) => $v !== ''));
        $ordered = $definition->type === ExerciseType::ReverseSequence || ($definition->payload['ordered'] ?? true);

        if ($ordered) {
            $score = $this->positionalScore($expected, $given, fn ($a, $b) => $a === $b);
        } else {
            $remaining = $expected;
            $hits = 0;
            foreach ($given as $value) {
                $index = array_search($value, $remaining, true);
                if ($index !== false) {
                    $hits++;
                    unset($remaining[$index]);
                }
            }
            $extras = max(0, count($given) - $hits);
            $score = max(0, $hits - $extras) / max(1, count($expected));
        }

        $tag = $definition->type === ExerciseType::ReverseSequence ? 'reverse_order_error' : 'recall_error';

        return EvaluationResult::fromScore($score, ['expected' => $definition->answerKey['items'], 'ordered' => $ordered], $tag);
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $items = $definition->payload['items'] ?? null;
        $answer = $definition->answerKey['items'] ?? null;
        if (! $this->isList($items) || count($items) < 2 || count($items) > 12 || ! $this->isList($answer)) {
            return ['Se necesitan entre 2 y 12 ítems y answer_key.items.'];
        }
        $seconds = $definition->payload['display_seconds'] ?? null;
        if (! is_numeric($seconds) || $seconds < 1 || $seconds > 30) {
            return ['payload.display_seconds debe estar entre 1 y 30.'];
        }
        $expected = $definition->type === ExerciseType::ReverseSequence ? array_reverse($items) : $items;
        if (array_map('strval', $expected) !== array_map('strval', $answer)) {
            return ['answer_key.items no coincide con los ítems mostrados'.($definition->type === ExerciseType::ReverseSequence ? ' invertidos.' : '.')];
        }

        return [];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['items' => array_map('strval', $definition->answerKey['items'] ?? [])];
    }
}
