<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\Normalizer;

/** Closed text answers: normalized match (case, accents, edge punctuation, spacing) against accepted list. */
class TextEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $text = $response['text'] ?? null;

        return is_string($text) && trim($text) !== '' && mb_strlen($text) <= 2000 ? [] : ['Escribe una respuesta (máx. 2000 caracteres).'];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $given = Normalizer::text((string) ($response['text'] ?? ''));
        $accepted = array_map(fn ($a) => Normalizer::text((string) $a), $definition->answerKey['accepted'] ?? []);

        return EvaluationResult::fromScore(in_array($given, $accepted, true) ? 1.0 : 0.0, ['accepted' => $definition->answerKey['accepted'] ?? []], 'text_mismatch');
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $accepted = $definition->answerKey['accepted'] ?? null;

        return $this->isList($accepted) && $accepted !== [] ? [] : ['answer_key.accepted debe ser una lista no vacía.'];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['text' => (string) ($definition->answerKey['accepted'][0] ?? '')];
    }
}
