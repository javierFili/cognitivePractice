<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;

/** reading_comprehension: several single-choice questions over a passage; partial credit. */
class MultiQuestionEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $answers = $response['answers'] ?? null;
        if (! is_array($answers)) {
            return ['Responde las preguntas.'];
        }
        foreach ($definition->payload['questions'] ?? [] as $question) {
            $keys = array_column($question['options'] ?? [], 'key');
            if (! in_array($answers[$question['id']] ?? null, $keys, true)) {
                return ['Responde todas las preguntas.'];
            }
        }

        return [];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $expected = $definition->answerKey['answers'];
        $results = [];
        foreach ($expected as $id => $key) {
            $results[$id] = ($response['answers'][$id] ?? null) === $key;
        }

        return EvaluationResult::fromScore(count(array_filter($results)) / max(1, count($results)), ['questions' => $results, 'expected' => $expected], 'reading_detail_missed');
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $questions = $definition->payload['questions'] ?? null;
        $answers = $definition->answerKey['answers'] ?? null;
        if (empty($definition->payload['passage']) || ! $this->isList($questions) || $questions === [] || ! is_array($answers)) {
            return ['reading_comprehension necesita passage, questions y answer_key.answers.'];
        }
        if (mb_strlen($definition->payload['passage']) > 4000) {
            return ['El pasaje supera 4000 caracteres.'];
        }
        foreach ($questions as $question) {
            $keys = array_column($question['options'] ?? [], 'key');
            if (empty($question['id']) || empty($question['prompt']) || count($keys) < 2) {
                return ['Cada pregunta necesita id, prompt y ≥ 2 opciones.'];
            }
            if (! in_array($answers[$question['id']] ?? null, $keys, true)) {
                return ["La respuesta de {$question['id']} no es una opción válida."];
            }
        }

        return count($answers) === count($questions) ? [] : ['Cada pregunta necesita exactamente una respuesta.'];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['answers' => $definition->answerKey['answers'] ?? []];
    }
}
