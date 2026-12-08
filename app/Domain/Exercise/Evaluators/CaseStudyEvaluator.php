<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\Normalizer;

/**
 * case_study (Level 4): a context and 2–6 chained steps (choice, numeric with tolerance, short text with keyword
 * criteria). A step may reveal information (`reveal`, shown after answering it) or change a constraint
 * (`constraint_change`, shown before it). Partial credit by step weight; correct at ≥ 0.8.
 */
class CaseStudyEvaluator extends BaseEvaluator
{
    public const PASS = 0.8;

    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $answers = $response['answers'] ?? null;
        if (! is_array($answers)) {
            return ['Responde los pasos del caso.'];
        }
        foreach ($definition->payload['steps'] ?? [] as $step) {
            $given = $answers[$step['id']] ?? null;
            $ok = match ($step['kind']) {
                'choice' => in_array($given, array_column($step['options'] ?? [], 'key'), true),
                'numeric' => Normalizer::number($given) !== null,
                default => is_string($given) && trim($given) !== '' && mb_strlen($given) <= 2000,
            };
            if (! $ok) {
                return ['Responde todos los pasos del caso.'];
            }
        }

        return [];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $total = 0.0;
        $earned = 0.0;
        $steps = [];
        foreach ($definition->payload['steps'] as $step) {
            $key = $definition->answerKey['steps'][$step['id']];
            $given = $response['answers'][$step['id']] ?? null;
            $ok = $this->stepCorrect($step['kind'], $key, $given);
            $weight = (float) ($step['weight'] ?? 1);
            $total += $weight;
            $earned += $ok ? $weight : 0;
            $steps[$step['id']] = $ok;
        }

        return EvaluationResult::fromScore($total > 0 ? $earned / $total : 0, ['steps' => $steps], 'case_step_missed', null, self::PASS);
    }

    private function stepCorrect(string $kind, array $key, mixed $given): bool
    {
        return match ($kind) {
            'choice' => $given === $key['choice'],
            'numeric' => (function () use ($key, $given) {
                $value = Normalizer::number($given);
                if ($value === null) {
                    return false;
                }
                $expected = (float) $key['value'];
                $tolerance = isset($key['relative']) ? abs($expected) * (float) $key['relative'] : (float) ($key['tolerance'] ?? 0.0001);

                return abs($value - $expected) <= $tolerance + 1e-9;
            })(),
            default => (function () use ($key, $given) {
                $text = ' '.Normalizer::text((string) $given).' ';
                foreach ($key['any_of'] ?? [] as $word) {
                    $needle = Normalizer::text((string) $word);
                    if ($needle !== '' && str_contains($text, $needle)) {
                        return true;
                    }
                }

                return false;
            })(),
        };
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $steps = $definition->payload['steps'] ?? null;
        $keys = $definition->answerKey['steps'] ?? null;
        if (empty($definition->payload['context']) || ! $this->isList($steps) || count($steps) < 2 || count($steps) > 6 || ! is_array($keys)) {
            return ['case_study necesita context, 2–6 steps y answer_key.steps.'];
        }
        if (mb_strlen($definition->payload['context']) > 4000) {
            return ['El contexto supera 4000 caracteres.'];
        }
        $ids = [];
        foreach ($steps as $step) {
            $id = $step['id'] ?? null;
            if (! $id || empty($step['prompt']) || ! in_array($step['kind'] ?? null, ['choice', 'numeric', 'text'], true) || isset($ids[$id])) {
                return ['Cada paso necesita id único, prompt y kind (choice, numeric o text).'];
            }
            $ids[$id] = true;
            $key = $keys[$id] ?? null;
            $valid = match ($step['kind']) {
                'choice' => count($step['options'] ?? []) >= 2 && in_array($key['choice'] ?? null, array_column($step['options'], 'key'), true),
                'numeric' => is_numeric($key['value'] ?? null),
                default => $this->isList($key['any_of'] ?? null) && $key['any_of'] !== [],
            };
            if (! $valid) {
                return ["La clave del paso {$id} no es válida para su tipo."];
            }
        }

        return count($keys) === count($steps) ? [] : ['Cada paso necesita exactamente una clave.'];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        $answers = [];
        foreach ($definition->payload['steps'] ?? [] as $step) {
            $key = $definition->answerKey['steps'][$step['id']] ?? [];
            $answers[$step['id']] = match ($step['kind']) {
                'choice' => $key['choice'] ?? null,
                'numeric' => (string) ($key['value'] ?? ''),
                default => (string) ($key['reference'] ?? ($key['any_of'][0] ?? '')),
            };
        }

        return ['answers' => $answers];
    }
}
