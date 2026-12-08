<?php

namespace App\Domain\Evaluation;

use App\Models\AssessmentAttempt;
use Illuminate\Support\Collection;

/**
 * Compares two evaluations module by module. A change is interpretable only when it exceeds both the test's own
 * threshold (25 points per module, 10 in the global index) and the standard error of the difference
 * √(SE₁² + SE₂²). Low scores tend to rise on a second measurement (regression to the mean) and repeating a form
 * raises scores through familiarity: both caveats are always returned.
 */
class EvaluationComparisonService
{
    /** Per-module score, SE and accuracy of any evaluation record (platform, imported or legacy external). */
    public function scores(AssessmentAttempt $attempt): Collection
    {
        $attempt->loadMissing('results', 'assessment');

        return $attempt->results->mapWithKeys(function ($r) {
            $details = $r->details ?? [];
            $module = $details['module_id'] ?? $this->moduleFromBaseline($details['baseline_key'] ?? null);

            return $module ? [$module => [
                'score' => $r->normalized === null ? null : (float) $r->normalized,
                'se' => isset($details['seScore']) ? (float) $details['seScore'] : (isset($details['se']) && ($details['se'] > 3) ? (float) $details['se'] : null),
                'accuracy' => $details['accuracy'] ?? (isset($details['correct'], $details['items']) && $details['items'] ? $details['correct'] / $details['items'] : null),
            ]] : [];
        });
    }

    public function compare(AssessmentAttempt $before, AssessmentAttempt $after): array
    {
        $a = $this->scores($before);
        $b = $this->scores($after);
        $moduleThreshold = (float) config('cognitive.evaluation.module_threshold');
        $rows = [];
        foreach (array_keys(config('cognitive.evaluation.modules')) as $module) {
            $x = $a->get($module);
            $y = $b->get($module);
            if (($x['score'] ?? null) === null && ($y['score'] ?? null) === null) {
                continue;
            }
            $delta = isset($x['score'], $y['score']) ? round($y['score'] - $x['score'], 1) : null;
            $se = isset($x['se'], $y['se']) ? round(sqrt($x['se'] ** 2 + $y['se'] ** 2), 1) : null;
            $threshold = max($moduleThreshold, $se ?? 0);
            $rows[] = [
                'module' => $module, 'label' => EvaluationService::moduleLabel($module),
                'before' => $x['score'] ?? null, 'after' => $y['score'] ?? null, 'delta' => $delta, 'threshold' => $threshold,
                'trend' => $delta === null ? null : ($delta >= $threshold ? 'up' : ($delta <= -$threshold ? 'down' : 'stable')),
            ];
        }
        $gA = $before->global_index ?? ($before->conditions['global_index'] ?? null);
        $gB = $after->global_index ?? ($after->conditions['global_index'] ?? null);
        $gDelta = $gA !== null && $gB !== null ? round((float) $gB - (float) $gA, 1) : null;
        $globalThreshold = (float) config('cognitive.evaluation.global_threshold');
        $sameForm = EvaluationService::formOf($before) !== null && EvaluationService::formOf($before) === EvaluationService::formOf($after);

        return [
            'before' => $this->label($before), 'after' => $this->label($after), 'rows' => $rows,
            'global' => ['before' => $gA, 'after' => $gB, 'delta' => $gDelta, 'threshold' => $globalThreshold,
                'trend' => $gDelta === null ? null : ($gDelta >= $globalThreshold ? 'up' : ($gDelta <= -$globalThreshold ? 'down' : 'stable'))],
            'same_form' => $sameForm,
            'caveats' => array_values(array_filter([
                'Solo se interpretan cambios que superan el umbral (25 puntos por módulo o el error típico de la diferencia, si es mayor; 10 en el índice global).',
                'Las puntuaciones bajas tienden a subir en una segunda medida aunque no haya aprendizaje (regresión a la media).',
                $sameForm ? 'Ambas evaluaciones usan la misma forma: los ítems de banco se repiten y la familiaridad eleva el resultado.' : 'La repetición del formato eleva el resultado aunque los ítems sean distintos (efecto de práctica).',
                'Una mejora en esta evaluación no demuestra por sí sola un aumento de la capacidad cognitiva general.',
            ])),
        ];
    }

    public function label(AssessmentAttempt $a): array
    {
        return ['uuid' => $a->uuid, 'form' => EvaluationService::formOf($a), 'source' => $a->source ?? 'platform',
            'date' => ($a->completed_at ?? $a->started_at)?->toDateString(), 'kind' => $a->assessment?->kind];
    }

    private function moduleFromBaseline(?string $key): ?string
    {
        if ($key === null) {
            return null;
        }
        $module = array_search($key, config('cognitive.evaluation.modules'), true);

        return $module === false ? null : $module;
    }
}
