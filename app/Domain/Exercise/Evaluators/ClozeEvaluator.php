<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\ExerciseType;
use App\Domain\Exercise\Normalizer;

/** grammar (case/accents-insensitive) and short_programming (whitespace-insensitive, case-sensitive). */
class ClozeEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $blanks = $response['blanks'] ?? null;
        if (! is_array($blanks)) {
            return ['Completa los huecos.'];
        }
        foreach (array_keys($definition->answerKey['blanks'] ?? []) as $id) {
            if (! is_string($blanks[$id] ?? null) || trim($blanks[$id]) === '' || mb_strlen($blanks[$id]) > 300) {
                return ['Completa todos los huecos.'];
            }
        }

        return [];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $isCode = $definition->type === ExerciseType::ShortProgramming;
        $normalize = $isCode ? fn ($v) => Normalizer::code((string) $v) : fn ($v) => Normalizer::text((string) $v);
        $blanks = $definition->answerKey['blanks'];
        $results = [];
        foreach ($blanks as $id => $accepted) {
            $given = $normalize($response['blanks'][$id] ?? '');
            $results[$id] = in_array($given, array_map($normalize, (array) $accepted), true);
        }
        $score = count($results) ? count(array_filter($results)) / count($results) : 0.0;

        return EvaluationResult::fromScore($score, ['blanks' => $results, 'expected' => $blanks], $isCode ? 'code_blank_wrong' : 'grammar_form_wrong');
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $field = $definition->type === ExerciseType::ShortProgramming ? 'template' : 'text';
        $text = (string) ($definition->payload[$field] ?? '');
        $blanks = $definition->answerKey['blanks'] ?? null;
        if ($text === '' || ! is_array($blanks) || $blanks === []) {
            return ["payload.{$field} y answer_key.blanks son obligatorios."];
        }
        foreach ($blanks as $id => $accepted) {
            if (! str_contains($text, "___{$id}___")) {
                return ["El hueco ___{$id}___ no aparece en payload.{$field}."];
            }
            if (! is_array($accepted) || $accepted === []) {
                return ["El hueco {$id} necesita al menos una respuesta aceptada."];
            }
        }
        preg_match_all('/___(\w+)___/', $text, $m);
        if (array_diff($m[1], array_map('strval', array_keys($blanks)))) {
            return ['Hay huecos en el texto sin respuesta definida.'];
        }

        return [];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['blanks' => array_map(fn ($a) => (string) ((array) $a)[0], $definition->answerKey['blanks'] ?? [])];
    }
}
