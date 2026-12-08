<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Data\EvaluationResult;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\Level4\DiagramSolver as S;

/**
 * diagram (Level 4): interactive tasks drawn by the client from data — `grid_path` (trace the shortest route through
 * waypoints), `rotate_fit` (turn and place a piece into the gap), `graph_path` (cheapest route) and `graph_cut`
 * (fewest nodes that disconnect two points). Valid but non-optimal answers earn 0.5.
 */
class DiagramEvaluator extends BaseEvaluator
{
    public const TASKS = ['grid_path', 'rotate_fit', 'graph_path', 'graph_cut'];

    public function validateResponse(ExerciseDefinition $definition, array $response): array
    {
        return match ($definition->payload['task'] ?? null) {
            'grid_path' => $this->isList($response['path'] ?? null) && count($response['path']) >= 2 && count($response['path']) <= 400
                && collect($response['path'])->every(fn ($c) => is_array($c) && count($c) === 2 && is_int($c[0]) && is_int($c[1])) ? [] : ['Traza un camino.'],
            'rotate_fit' => in_array($response['rotation'] ?? null, [0, 90, 180, 270], true) && is_int($response['row'] ?? null) && is_int($response['col'] ?? null)
                ? [] : ['Gira y coloca la pieza.'],
            'graph_path' => $this->isList($response['path'] ?? null) && count($response['path']) >= 2 && collect($response['path'])->every(fn ($n) => is_string($n))
                ? [] : ['Selecciona el recorrido nodo a nodo.'],
            'graph_cut' => $this->isList($response['nodes'] ?? null) && $response['nodes'] !== [] && count($response['nodes']) <= 5
                ? [] : ['Selecciona los nodos.'],
            default => ['Tarea de diagrama desconocida.'],
        };
    }

    public function evaluate(ExerciseDefinition $definition, array $response): EvaluationResult
    {
        $p = $definition->payload;
        switch ($p['task']) {
            case 'grid_path':
                $check = S::checkGridPath($p, $response['path']);
                $optimal = count(S::gridPath($p) ?? []) - 1;
                $score = ! $check['valid'] ? 0.0 : ($check['moves'] <= $optimal ? 1.0 : 0.5);

                return EvaluationResult::fromScore($score, ['moves' => $check['moves'], 'optimal' => $optimal, 'error' => $check['error']],
                    $check['valid'] ? 'path_not_shortest' : 'path_invalid');
            case 'rotate_fit':
                $ok = S::fits($p, $response['rotation'], $response['row'], $response['col']);

                return EvaluationResult::fromScore($ok ? 1.0 : 0.0, ['fits' => $ok], 'piece_misplaced');
            case 'graph_path':
                $check = S::checkGraphPath($p, $response['path']);
                $optimal = S::shortestCost($p);
                $score = ! $check['valid'] ? 0.0 : ($check['cost'] <= $optimal ? 1.0 : 0.5);

                return EvaluationResult::fromScore($score, ['cost' => $check['cost'], 'optimal' => $optimal, 'error' => $check['error']],
                    $check['valid'] ? 'path_not_shortest' : 'path_invalid');
            default: // graph_cut
                $nodes = array_values(array_unique(array_map('strval', $response['nodes'])));
                $valid = ! in_array($p['from'], $nodes, true) && ! in_array($p['to'], $nodes, true) && S::shortestCost($p, $nodes) === null;
                $min = count(S::minCut($p) ?? []);
                $score = ! $valid ? 0.0 : (count($nodes) <= $min ? 1.0 : 0.5);

                return EvaluationResult::fromScore($score, ['disconnects' => $valid, 'size' => count($nodes), 'minimum' => $min],
                    $valid ? 'cut_not_minimal' : 'cut_invalid');
        }
    }

    public function validateDefinition(ExerciseDefinition $definition): array
    {
        $p = $definition->payload;
        $task = $p['task'] ?? null;
        if (! in_array($task, self::TASKS, true)) {
            return ['diagram necesita task: '.implode(', ', self::TASKS).'.'];
        }
        $cell = fn ($c) => is_array($c) && count($c) === 2 && is_int($c[0]) && is_int($c[1]);

        return match ($task) {
            'grid_path' => ! is_int($p['rows'] ?? null) || ! is_int($p['cols'] ?? null) || $p['rows'] < 2 || $p['cols'] < 2 || $p['rows'] > 12 || $p['cols'] > 12
                || ! $cell($p['start'] ?? null) || ! $cell($p['goal'] ?? null) ? ['grid_path necesita rows/cols (2–12), start y goal.']
                : (S::gridPath($p) === null ? ['No hay camino posible.'] : []),
            'rotate_fit' => ! is_array($p['board'] ?? null) || ! $this->isList($p['piece'] ?? null) || count($p['piece']) < 3
                ? ['rotate_fit necesita board (rows, cols, filled) y piece.'] : (S::fitSolution($p) === null ? ['La pieza no encaja en ninguna posición.'] : []),
            default => ! $this->isList($p['nodes'] ?? null) || count($p['nodes']) < 3 || count($p['nodes']) > 12 || ! $this->isList($p['edges'] ?? null)
                || empty($p['from']) || empty($p['to']) ? ['El grafo necesita 3–12 nodos, edges, from y to.']
                : ($task === 'graph_path' ? (S::shortestCost($p) === null ? ['No hay recorrido posible.'] : []) : (S::minCut($p) === null ? ['No hay corte de ≤ 3 nodos.'] : [])),
        };
    }

    public function correctResponse(ExerciseDefinition $definition): array
    {
        $p = $definition->payload;

        return match ($p['task'] ?? null) {
            'grid_path' => ['path' => S::gridPath($p) ?? []],
            'rotate_fit' => S::fitSolution($p) ?? [],
            'graph_path' => ['path' => S::shortestPath($p) ?? []],
            default => ['nodes' => S::minCut($p) ?? []],
        };
    }
}
