<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\Normalizer;

class LogicGridEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        return is_array($response['solution'] ?? null) ? [] : ['Completa la cuadrícula.'];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $solution = $definition->answerKey['solution'];
        $given = $response['solution'] ?? [];
        $cells = 0;
        $hits = 0;
        foreach ($solution as $entity => $attributes) {
            foreach ($attributes as $key => $value) {
                $cells++;
                if (Normalizer::token($given[$entity][$key] ?? '') === Normalizer::token($value)) {
                    $hits++;
                }
            }
        }

        return EvaluationResult::fromScore($cells ? $hits / $cells : 0.0, ['expected' => $solution], 'constraint_violated');
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $entities = $definition->payload['entities'] ?? null;
        $attributes = $definition->payload['attributes'] ?? null;
        $solution = $definition->answerKey['solution'] ?? null;
        if (! $this->isList($entities) || count($entities) < 2 || ! $this->isList($attributes) || $attributes === [] || ! is_array($solution)) {
            return ['logic_grid necesita entities, attributes y answer_key.solution.'];
        }
        if (empty($definition->payload['clues'])) {
            return ['logic_grid necesita pistas (clues).'];
        }
        foreach ($attributes as $attribute) {
            $values = $attribute['values'] ?? [];
            if (empty($attribute['key']) || count($values) !== count($entities)) {
                return ['Cada atributo necesita key y tantos valores como entidades.'];
            }
            $used = [];
            foreach ($entities as $entity) {
                $value = $solution[$entity][$attribute['key']] ?? null;
                if (! in_array($value, $values, true)) {
                    return ["La solución de {$entity} para {$attribute['key']} no es un valor válido."];
                }
                $used[] = $value;
            }
            if (count(array_unique($used)) !== count($used)) {
                return ["Los valores de {$attribute['key']} deben asignarse una sola vez."];
            }
        }

        return [];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['solution' => $definition->answerKey['solution'] ?? []];
    }
}
