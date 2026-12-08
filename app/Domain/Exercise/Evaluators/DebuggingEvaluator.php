<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;

/** Locate the faulty line (50 %) and choose the right fix (50 %). */
class DebuggingEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $lines = count(explode("\n", (string) ($definition->payload['code'] ?? '')));
        $line = $response['line'] ?? null;
        if (! is_int($line) || $line < 1 || $line > $lines) {
            return ['Indica la línea con el error.'];
        }

        return $definition->option((string) ($response['choice'] ?? '')) ? [] : ['Elige la corrección.'];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $lineOk = (int) ($response['line'] ?? 0) === (int) $definition->answerKey['line'];
        $option = $definition->option((string) ($response['choice'] ?? ''));
        $fixOk = $option !== null && $option['correct'];
        $tag = ! $lineOk ? 'bug_not_located' : ($option['mistake_tag'] ?? 'wrong_fix');

        return EvaluationResult::fromScore(($lineOk ? 0.5 : 0) + ($fixOk ? 0.5 : 0), [
            'line_correct' => $lineOk, 'fix_correct' => $fixOk, 'expected_line' => (int) $definition->answerKey['line'], 'correct' => $definition->correctOptionKeys(),
        ], $tag, $option['feedback'] ?? null);
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $errors = $this->requireKeys($definition->payload, ['language', 'code'], 'payload');
        $lines = count(explode("\n", (string) ($definition->payload['code'] ?? '')));
        $line = $definition->answerKey['line'] ?? null;
        if (! is_int($line) || $line < 1 || $line > $lines) {
            $errors[] = 'answer_key.line debe ser una línea existente del código (1-based).';
        }

        return array_merge($errors, $this->validateOptions($definition, 1, 1));
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['line' => (int) ($definition->answerKey['line'] ?? 0), 'choice' => $definition->correctOptionKeys()[0] ?? null];
    }
}
