<?php

namespace App\Domain\Content;

use App\Domain\Exercise\EvaluatorRegistry;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\ExerciseFormat;
use App\Domain\Exercise\ExerciseType;
use Throwable;

/**
 * Single validation pipeline for every exercise entering the bank (seed files, procedural generators,
 * AI drafts). Steps: structure → content → answer self-check → explanation.
 */
class ExerciseDefinitionValidator
{
    public const CONTEXTS = ['abstract', 'everyday', 'programming'];

    private const TEXT_LIMITS = ['prompt' => 2000, 'learning_objective' => 500, 'instructions' => 1000, 'explanation' => 4000];

    public function __construct(private readonly EvaluatorRegistry $registry) {}

    /** @return array{valid: bool, errors: list<string>, checks: array<string, bool>} */
    public function validate(array $data): array
    {
        $errors = [];
        $checks = ['structure' => false, 'content' => false, 'answers' => false, 'explanation' => false];

        // 1. Structure
        foreach (['code', 'type', 'difficulty', 'learning_objective', 'prompt', 'explanation', 'solution_steps'] as $field) {
            if (! isset($data[$field]) || $data[$field] === '' || $data[$field] === []) {
                $errors[] = "Campo obligatorio ausente: {$field}.";
            }
        }
        $type = ExerciseType::tryFrom((string) ($data['type'] ?? ''));
        if (! $type) {
            $errors[] = 'Tipo de ejercicio no soportado: '.($data['type'] ?? '(vacío)').'.';
        }
        if (isset($data['code']) && ! preg_match('/^[a-z0-9][a-z0-9-]{2,119}$/', (string) $data['code'])) {
            $errors[] = 'El código debe ser kebab-case en minúsculas (3–120 caracteres).';
        }
        if (! is_int($data['difficulty'] ?? null) || $data['difficulty'] < 1 || $data['difficulty'] > 5) {
            $errors[] = 'La dificultad debe ser un entero entre 1 y 5.';
        }
        $seconds = $data['estimated_seconds'] ?? 60;
        if (! is_int($seconds) || $seconds < 10 || $seconds > 900) {
            $errors[] = 'estimated_seconds debe estar entre 10 y 900.';
        }
        foreach (['payload', 'answer_key'] as $field) {
            if (isset($data[$field]) && ! is_array($data[$field])) {
                $errors[] = "{$field} debe ser un objeto.";
            }
        }
        foreach (['options', 'hints', 'solution_steps', 'common_mistakes', 'tags'] as $field) {
            if (isset($data[$field]) && (! is_array($data[$field]) || ! array_is_list($data[$field]))) {
                $errors[] = "{$field} debe ser una lista.";
            }
        }
        if (isset($data['family']) && ! preg_match('/^[a-z0-9][a-z0-9.-]{2,119}$/', (string) $data['family'])) {
            $errors[] = 'family debe ser kebab-case (3–120 caracteres).';
        }
        if (isset($data['context']) && ! in_array($data['context'], self::CONTEXTS, true)) {
            $errors[] = 'context debe ser uno de: '.implode(', ', self::CONTEXTS).'.';
        }
        // v1.2 (CONTENT_GUIDELINES.md): task format, secondary skills with weight, rationale and quality metadata.
        if (isset($data['format']) && ExerciseFormat::tryFrom((string) $data['format']) === null) {
            $errors[] = 'format debe ser uno de: '.implode(', ', ExerciseFormat::values()).'.';
        }
        if (isset($data['secondary_skills'])) {
            if (! is_array($data['secondary_skills']) || ! array_is_list($data['secondary_skills']) || count($data['secondary_skills']) > 3) {
                $errors[] = 'secondary_skills debe ser una lista de como máximo 3 elementos.';
            } else {
                foreach ($data['secondary_skills'] as $secondary) {
                    $weight = is_array($secondary) ? ($secondary['weight'] ?? 0.4) : null;
                    if (! is_array($secondary) || ! is_string($secondary['skill'] ?? null) || ! is_numeric($weight) || $weight < 0.1 || $weight > 0.6) {
                        $errors[] = 'Cada habilidad secundaria necesita «skill» (código) y un «weight» entre 0,1 y 0,6.';
                        break;
                    }
                }
            }
        }
        if (isset($data['rationale']) && (! is_string($data['rationale']) || mb_strlen($data['rationale']) > 1500)) {
            $errors[] = 'rationale debe ser un texto de como máximo 1500 caracteres.';
        }
        if (isset($data['quality']) && (! is_array($data['quality']) || array_is_list($data['quality']))) {
            $errors[] = 'quality debe ser un objeto.';
        }
        foreach ($data['options'] ?? [] as $option) {
            if (is_array($option) && isset($option['error_category']) && ! in_array($option['error_category'], ErrorCategory::values(), true)) {
                $errors[] = "error_category no válida: {$option['error_category']}.";
            }
        }
        $checks['structure'] = $errors === [];

        if (! $checks['structure'] || ! $type) {
            return ['valid' => false, 'errors' => $errors, 'checks' => $checks];
        }

        // 2. Content
        $contentErrors = [];
        foreach (self::TEXT_LIMITS as $field => $limit) {
            if (isset($data[$field]) && mb_strlen((string) $data[$field]) > $limit) {
                $contentErrors[] = "{$field} supera {$limit} caracteres.";
            }
        }
        if (count($data['hints'] ?? []) > 3) {
            $contentErrors[] = 'Máximo 3 pistas.';
        }
        if ($this->containsMarkup($data)) {
            $contentErrors[] = 'El contenido no puede incluir HTML ni scripts.';
        }
        if (! $type->usesOptions() && ($data['options'] ?? []) !== []) {
            $contentErrors[] = "El tipo {$type->value} no usa opciones.";
        }
        $errors = array_merge($errors, $contentErrors);
        $checks['content'] = $contentErrors === [];

        // 3. Answers: definition validity + self-check with the canonical correct response
        $answerErrors = [];
        try {
            $definition = ExerciseDefinition::fromArray($data);
            $evaluator = $this->registry->for($definition);
            $answerErrors = $evaluator->validateDefinition($definition);

            if ($answerErrors === []) {
                $correct = $evaluator->correctResponse($definition);
                if ($evaluator->validateResponse($definition, $correct) !== [] || $evaluator->evaluate($definition, $correct)->score < 1.0) {
                    $answerErrors[] = 'La respuesta correcta no obtiene la puntuación máxima (clave inconsistente).';
                }
                foreach ($definition->options as $option) {
                    if (! $option['correct'] && in_array($type, [ExerciseType::SingleChoice, ExerciseType::PatternRecognition, ExerciseType::Vocabulary], true)
                        && $evaluator->evaluate($definition, ['choice' => $option['key']])->isCorrect) {
                        $answerErrors[] = "El distractor {$option['key']} se evalúa como correcto.";
                    }
                }
            }
        } catch (Throwable $e) {
            $answerErrors[] = 'Definición no evaluable: '.$e->getMessage();
        }
        $errors = array_merge($errors, $answerErrors);
        $checks['answers'] = $answerErrors === [];

        // 4. Explanation
        $explanationErrors = [];
        if (mb_strlen(trim((string) ($data['explanation'] ?? ''))) < 20) {
            $explanationErrors[] = 'La explicación es demasiado breve.';
        }
        if (count(array_filter($data['solution_steps'] ?? [], fn ($s) => is_string($s) && trim($s) !== '')) < 2) {
            $explanationErrors[] = 'La solución paso a paso necesita al menos 2 pasos.';
        }
        $errors = array_merge($errors, $explanationErrors);
        $checks['explanation'] = $explanationErrors === [];

        return ['valid' => $errors === [], 'errors' => $errors, 'checks' => $checks];
    }

    private function containsMarkup(array $data): bool
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE) ?: '';

        return (bool) preg_match('/<\s*\/?\s*(script|iframe|object|embed|style|img|svg|link|meta|a\s)|javascript:|<[^>]*\bon[a-z]+\s*=/i', $json);
    }
}
