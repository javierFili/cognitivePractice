<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\Normalizer;

/** code_tracing: compares the predicted output line by line (trimmed). The code is never executed. */
class CodeOutputEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $output = $response['output'] ?? null;

        return is_string($output) && mb_strlen($output) <= 2000 ? [] : ['Escribe la salida del programa.'];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $given = Normalizer::output((string) ($response['output'] ?? ''));
        $accepted = array_unique(array_merge([$definition->answerKey['output']], $definition->answerKey['accepted'] ?? []));
        $match = false;
        foreach ($accepted as $candidate) {
            if (Normalizer::output((string) $candidate) === $given) {
                $match = true;
                break;
            }
        }

        $partial = 0.0;
        if (! $match) {
            $expectedLines = explode("\n", Normalizer::output((string) $definition->answerKey['output']));
            $givenLines = explode("\n", $given);
            $partial = count($expectedLines) > 1 ? $this->positionalScore($expectedLines, $givenLines, fn ($a, $b) => $a === $b) * 0.9 : 0.0;
        }

        return EvaluationResult::fromScore($match ? 1.0 : $partial, ['expected' => $definition->answerKey['output']], 'trace_error');
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $errors = $this->requireKeys($definition->payload, ['language', 'code'], 'payload');
        if (! is_string($definition->answerKey['output'] ?? null)) {
            $errors[] = 'answer_key.output debe ser texto.';
        }

        return $errors;
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['output' => (string) ($definition->answerKey['output'] ?? '')];
    }
}
