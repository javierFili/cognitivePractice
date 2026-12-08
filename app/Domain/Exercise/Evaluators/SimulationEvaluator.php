<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\Level4\SimulationEngine;
use Throwable;

/**
 * simulation (Level 4): the learner sets the controls of a deterministic model and may preview it a limited number
 * of times (`max_runs`). Correct when the goal is met and, if the goal optimises a control, with its best value;
 * meeting the goal with a non-optimal value earns 0.6.
 */
class SimulationEvaluator extends BaseEvaluator
{
    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        $controls = $response['controls'] ?? null;
        if (! is_array($controls)) {
            return ['Ajusta los controles de la simulación.'];
        }
        foreach ($definition->payload['controls'] ?? [] as $c) {
            $v = $controls[$c['id']] ?? null;
            $step = max(1, (int) ($c['step'] ?? 1));
            if (! is_numeric($v) || (int) $v != $v || $v < $c['min'] || $v > $c['max'] || ((int) $v - (int) $c['min']) % $step !== 0) {
                return ["Valor no válido para «{$c['label']}»."];
            }
        }
        $runs = $response['runs'] ?? 0;
        if (! is_int($runs) || $runs < 0 || $runs > (int) ($definition->payload['max_runs'] ?? 3) + 1) {
            return ['Número de pruebas no válido.'];
        }

        return [];
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $p = $definition->payload;
        $controls = array_map('intval', array_intersect_key($response['controls'], array_flip(array_column($p['controls'], 'id'))));
        $run = SimulationEngine::run($p['model'], $p['params'] ?? [], $controls, (int) $p['steps']);
        $meets = SimulationEngine::meets($p['goal'], $run['metrics']);
        $optimal = true;
        $best = null;
        if ($meets && ($opt = $p['goal']['optimize'] ?? null)) {
            $best = SimulationEngine::best($p);
            $optimal = $best !== null && $controls[$opt['control']] === $best[$opt['control']];
        }
        $score = $meets ? ($optimal ? 1.0 : 0.6) : 0.0;

        return EvaluationResult::fromScore($score, ['metrics' => $run['metrics'], 'meets_goal' => $meets, 'optimal' => $meets && $optimal,
            'runs' => $response['runs'] ?? 0], $meets ? 'simulation_not_optimal' : 'simulation_goal_missed');
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $p = $definition->payload;
        if (! in_array($p['model'] ?? null, SimulationEngine::MODELS, true)) {
            return ['simulation necesita model: '.implode(', ', SimulationEngine::MODELS).'.'];
        }
        if (! $this->isList($p['controls'] ?? null) || $p['controls'] === [] || ! is_int($p['steps'] ?? null) || $p['steps'] < 1 || $p['steps'] > 60) {
            return ['simulation necesita controls y steps (1–60).'];
        }
        foreach ($p['controls'] as $c) {
            if (empty($c['id']) || empty($c['label']) || ! is_int($c['min'] ?? null) || ! is_int($c['max'] ?? null) || $c['min'] > $c['max']) {
                return ['Cada control necesita id, label, min y max enteros.'];
            }
        }
        $goal = $p['goal'] ?? null;
        if (! is_array($goal) || empty($goal['metric']) || empty($goal['description']) || ! in_array($goal['op'] ?? null, ['<=', '>=', '==', 'between'], true)) {
            return ['simulation necesita goal con metric, op, value y description.'];
        }
        try {
            $best = SimulationEngine::best($p);
        } catch (Throwable $e) {
            return [$e->getMessage()];
        }
        if ($best === null) {
            return ['Ninguna combinación de controles cumple el objetivo.'];
        }
        // Not trivial: the initial control values must not already meet the goal.
        $initial = array_column($p['controls'], 'initial', 'id') + array_column($p['controls'], 'min', 'id');
        if (SimulationEngine::meets($goal, SimulationEngine::run($p['model'], $p['params'] ?? [], $initial, $p['steps'])['metrics'])
            && ($goal['optimize'] ?? null) === null) {
            return ['Los valores iniciales ya cumplen el objetivo: el ejercicio sería trivial.'];
        }

        return [];
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        return ['controls' => SimulationEngine::best($definition->payload) ?? [], 'runs' => 0];
    }
}
