<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\Normalizer;

/**
 * Open answers (pseudocode, open text): deterministic keyword rubric. Each criterion is met if any of its
 * normalized keywords appears in the normalized answer. Score = weighted share of met criteria; pass ≥ 0.7.
 * The rubric is transparent: the user sees which criteria were met. Optional AI feedback never changes it.
 */
class RubricEvaluator extends BaseEvaluator
{
    public const PASS = 0.7;

    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $text = $response['text'] ?? null;

        return is_string($text) && mb_strlen(trim($text)) >= 3 && mb_strlen($text) <= 5000 ? [] : ['Escribe tu respuesta (entre 3 y 5000 caracteres).'];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $text = ' '.Normalizer::text((string) ($response['text'] ?? '')).' ';

        // Closed match first (open text_answer may also list accepted answers).
        foreach ($definition->answerKey['accepted'] ?? [] as $accepted) {
            if (trim($text) === Normalizer::text((string) $accepted)) {
                return EvaluationResult::fromScore(1.0, ['criteria' => []]);
            }
        }

        $total = 0.0;
        $met = 0.0;
        $criteria = [];
        foreach ($definition->answerKey['rubric'] ?? [] as $criterion) {
            $weight = (float) ($criterion['weight'] ?? 1);
            $total += $weight;
            $hit = false;
            foreach ($criterion['any_of'] ?? [] as $keyword) {
                $needle = Normalizer::text((string) $keyword);
                if ($needle !== '' && str_contains($text, $needle)) {
                    $hit = true;
                    break;
                }
            }
            $met += $hit ? $weight : 0;
            $criteria[] = ['criterion' => $criterion['criterion'] ?? '', 'met' => $hit];
        }

        $score = $total > 0 ? $met / $total : 0.0;
        $missing = collect($criteria)->firstWhere('met', false);

        return EvaluationResult::fromScore($score, ['criteria' => $criteria, 'rubric' => true], $missing ? 'rubric_incomplete' : null, null, self::PASS);
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $rubric = $definition->answerKey['rubric'] ?? null;
        if (! $this->isList($rubric) || count($rubric) < 1) {
            return ['answer_key.rubric debe tener al menos un criterio.'];
        }
        foreach ($rubric as $i => $criterion) {
            if (empty($criterion['criterion']) || ! $this->isList($criterion['any_of'] ?? null) || $criterion['any_of'] === []) {
                return ["El criterio {$i} necesita «criterion» y una lista «any_of»."];
            }
        }

        return [];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        if (! empty($definition->answerKey['reference'])) {
            return ['text' => (string) $definition->answerKey['reference']];
        }
        $words = collect($definition->answerKey['rubric'] ?? [])->map(fn ($c) => $c['any_of'][0] ?? '')->implode(' ');

        return ['text' => $definition->answerKey['accepted'][0] ?? $words];
    }
}
