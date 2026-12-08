<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\Level4\ListScheduler;

/**
 * schedule_plan (Level 4): order tasks with durations and dependencies for N workers so that the plan finishes
 * within the target time (list scheduling). Respecting dependencies but missing the target earns 0.5.
 */
class SchedulePlanEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $ids = array_column($definition->payload['tasks'] ?? [], 'id');
        $order = $response['order'] ?? null;

        return $this->isList($order) && count($order) === count($ids) && array_diff($ids, $order) === [] ? [] : ['Ordena todas las tareas.'];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $p = $definition->payload;
        $r = ListScheduler::schedule($p['tasks'], (int) $p['workers'], $response['order']);
        $score = ! $r['valid'] ? 0.0 : ($r['makespan'] <= $p['target'] ? 1.0 : 0.5);

        return EvaluationResult::fromScore($score, ['makespan' => $r['makespan'], 'target' => $p['target'], 'error' => $r['error'], 'slots' => $r['slots']],
            $r['valid'] ? 'plan_too_long' : 'dependency_violated');
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $p = $definition->payload;
        $tasks = $p['tasks'] ?? null;
        if (! $this->isList($tasks) || count($tasks) < 3 || count($tasks) > 8 || ! is_int($p['workers'] ?? null) || $p['workers'] < 1 || $p['workers'] > 4 || ! is_int($p['target'] ?? null)) {
            return ['schedule_plan necesita 3–8 tasks, workers (1–4) y target.'];
        }
        $ids = array_column($tasks, 'id');
        foreach ($tasks as $t) {
            if (empty($t['id']) || empty($t['label']) || ! is_int($t['duration'] ?? null) || $t['duration'] < 1 || array_diff($t['deps'] ?? [], $ids) !== []) {
                return ['Cada tarea necesita id, label, duration ≥ 1 y dependencias existentes.'];
            }
        }
        $best = ListScheduler::best($tasks, $p['workers']);
        if ($best === null) {
            return ['Las dependencias forman un ciclo.'];
        }
        if ($best['makespan'] > $p['target']) {
            return ["El objetivo ({$p['target']}) es inalcanzable: el mejor plan dura {$best['makespan']}."];
        }

        return [];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        $p = $definition->payload;

        return ['order' => $definition->answerKey['order'] ?? (ListScheduler::best($p['tasks'] ?? [], (int) ($p['workers'] ?? 1))['order'] ?? [])];
    }
}
