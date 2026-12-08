<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\Normalizer;

/**
 * open_response (Level 4, decision D25): structured rubric. Public criteria (payload.criteria) are checked
 * deterministically when the answer key has a `check` (keywords), otherwise by the learner's guided
 * self-assessment. At least one criterion must be checkable. Passing at 0.7. Its evidence weighs 0.5 in I1 and
 * the score feeds T4 (explanation). The AI may only suggest which criteria are met; it never sets the score.
 */
class OpenResponseEvaluator extends BaseEvaluator
{
    public const PASS = 0.7;

    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $text = $response['text'] ?? null;
        if (! is_string($text) || mb_strlen(trim($text)) < 10 || mb_strlen($text) > 5000) {
            return ['Escribe tu respuesta (entre 10 y 5000 caracteres).'];
        }
        $self = $response['self'] ?? [];

        return is_array($self) ? [] : ['Autoevaluación no válida.'];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $text = ' '.Normalizer::text((string) $response['text']).' ';
        $descriptions = array_column($definition->payload['criteria'], 'description', 'id');
        $total = 0.0;
        $earned = 0.0;
        $criteria = [];
        foreach ($definition->answerKey['rubric'] as $c) {
            $points = (float) ($c['points'] ?? 1);
            $total += $points;
            if (isset($c['check'])) {
                $met = false;
                foreach ($c['check']['any_of'] ?? [] as $word) {
                    $needle = Normalizer::text((string) $word);
                    if ($needle !== '' && str_contains($text, $needle)) {
                        $met = true;
                        break;
                    }
                }
                $by = 'check';
            } else {
                $met = (bool) ($response['self'][$c['id']] ?? false);
                $by = 'self';
            }
            $earned += $met ? $points : 0;
            $criteria[] = ['id' => $c['id'], 'criterion' => $descriptions[$c['id']] ?? $c['id'], 'met' => $met, 'by' => $by];
        }
        $score = $total > 0 ? $earned / $total : 0;

        return EvaluationResult::fromScore($score, ['criteria' => $criteria, 'rubric' => true, 'self_assessed' => true], 'rubric_incomplete', null, self::PASS);
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $criteria = $definition->payload['criteria'] ?? null;
        $rubric = $definition->answerKey['rubric'] ?? null;
        if (! $this->isList($criteria) || ! $this->isList($rubric) || count($criteria) < 2 || count($criteria) > 6) {
            return ['open_response necesita 2–6 payload.criteria y answer_key.rubric.'];
        }
        $ids = array_column($criteria, 'id');
        if (array_diff($ids, array_column($rubric, 'id')) !== [] || count($rubric) !== count($criteria)) {
            return ['Cada criterio público necesita su entrada en la rúbrica (mismos id).'];
        }
        $checkable = 0;
        foreach ($rubric as $c) {
            if (isset($c['check'])) {
                if (! $this->isList($c['check']['any_of'] ?? null) || $c['check']['any_of'] === []) {
                    return ["La comprobación del criterio {$c['id']} necesita una lista any_of."];
                }
                $checkable++;
            }
        }
        if ($checkable === 0) {
            return ['Al menos un criterio debe comprobarse automáticamente (check).'];
        }

        return empty($definition->answerKey['exemplars']['good']) ? ['Falta la respuesta modelo (answer_key.exemplars.good).'] : [];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['text' => (string) ($definition->answerKey['exemplars']['good'] ?? ''),
            'self' => array_fill_keys(array_column($definition->payload['criteria'] ?? [], 'id'), true)];
    }
}
