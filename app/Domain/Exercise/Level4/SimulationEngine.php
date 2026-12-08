<?php

namespace App\Domain\Exercise\Level4;

use InvalidArgumentException;

/**
 * Deterministic step models of the `simulation` exercise type (LEVEL_4_COGNITIVE_INTEGRATION.md §4). Integer
 * arithmetic only (intdiv truncates toward zero), so the TypeScript twin (resources/js/lib/level4/simulation.ts)
 * produces exactly the same series; tests/Fixtures/level4-simulation-cases.json pins both.
 */
class SimulationEngine
{
    public const MODELS = ['queue', 'stock_flow', 'inventory', 'population'];

    /** @return array{series: list<int>, metrics: array<string, int>} */
    public static function run(string $model, array $params, array $controls, int $steps): array
    {
        $steps = max(1, min(200, $steps));
        $i = fn (array $a, string $k, int $default = 0) => (int) ($a[$k] ?? $default);
        $cycle = fn (array $list, int $t) => $list === [] ? 0 : (int) $list[$t % count($list)];
        $series = [];

        switch ($model) {
            case 'queue':
                $q = $i($params, 'initial');
                $capacity = $i($controls, 'servers') * $i($params, 'service_rate', 1);
                $arrivals = array_values($params['arrivals'] ?? []);
                for ($t = 0; $t < $steps; $t++) {
                    $q = max(0, $q + $cycle($arrivals, $t) - $capacity);
                    $series[] = $q;
                }
                $metrics = ['max_queue' => max($series), 'final_queue' => end($series), 'total_waiting' => array_sum($series)];
                break;

            case 'stock_flow':
                $s = $i($params, 'initial');
                $inflow = $i($controls, 'inflow', $i($params, 'inflow'));
                $pct = $i($controls, 'outflow_pct', $i($params, 'outflow_pct'));
                for ($t = 0; $t < $steps; $t++) {
                    $s = max(0, $s + $inflow - intdiv($s * $pct, 100));
                    $series[] = $s;
                }
                $metrics = ['final_stock' => end($series), 'max_stock' => max($series), 'min_stock' => min($series)];
                break;

            case 'inventory':
                $stock = $i($params, 'initial');
                $lead = $i($params, 'lead_time');
                $demand = array_values($params['demand'] ?? []);
                $reorder = $i($controls, 'reorder_point');
                $qty = $i($controls, 'order_qty');
                $pipeline = [];
                $stockouts = 0;
                $orders = 0;
                for ($t = 0; $t < $steps; $t++) {
                    foreach ($pipeline as $k => [$at, $amount]) {
                        if ($at === $t) {
                            $stock += $amount;
                            unset($pipeline[$k]);
                        }
                    }
                    $d = $cycle($demand, $t);
                    if ($stock >= $d) {
                        $stock -= $d;
                    } else {
                        $stockouts++;
                        $stock = 0;
                    }
                    $onOrder = array_sum(array_column($pipeline, 1));
                    if ($qty > 0 && $stock + $onOrder <= $reorder) {
                        $pipeline[] = [$t + $lead + 1, $qty];
                        $orders++;
                    }
                    $series[] = $stock;
                }
                $metrics = ['stockouts' => $stockouts, 'max_stock' => max($series), 'final_stock' => end($series), 'orders' => $orders,
                    'avg_stock' => intdiv(array_sum($series), $steps)];
                break;

            case 'population':
                $p = $i($params, 'initial');
                $growth = $i($params, 'growth_pct');
                $capacity = max(1, $i($params, 'capacity', 1));
                $harvest = $i($controls, 'harvest');
                $total = 0;
                for ($t = 0; $t < $steps; $t++) {
                    $taken = min($harvest, $p);
                    $p = max(0, $p + intdiv($p * $growth * ($capacity - $p), 100 * $capacity) - $taken);
                    $total += $taken;
                    $series[] = $p;
                }
                $metrics = ['final_population' => end($series), 'min_population' => min($series), 'total_harvest' => $total];
                break;

            default:
                throw new InvalidArgumentException("Modelo de simulación desconocido: {$model}");
        }

        return ['series' => $series, 'metrics' => $metrics];
    }

    /** Whether a metric value meets the goal constraint. */
    public static function meets(array $goal, array $metrics): bool
    {
        $v = $metrics[$goal['metric']] ?? null;
        if ($v === null) {
            return false;
        }

        return match ($goal['op'] ?? '<=') {
            '<=' => $v <= $goal['value'],
            '>=' => $v >= $goal['value'],
            '==' => $v == $goal['value'],
            'between' => $v >= $goal['value'] && $v <= $goal['value2'],
            default => false,
        };
    }

    /** Every combination of the control grid (bounded). @return list<array<string, int>> */
    public static function grid(array $controls, int $limit = 20000): array
    {
        $combos = [[]];
        foreach ($controls as $c) {
            $values = range((int) $c['min'], (int) $c['max'], max(1, (int) ($c['step'] ?? 1)));
            $next = [];
            foreach ($combos as $combo) {
                foreach ($values as $v) {
                    $next[] = $combo + [$c['id'] => $v];
                    if (count($next) > $limit) {
                        throw new InvalidArgumentException('La rejilla de controles es demasiado grande.');
                    }
                }
            }
            $combos = $next;
        }

        return $combos;
    }

    /**
     * Best feasible controls: meet the goal and, when `optimize` is set, take the min/max of that control
     * (ties broken by the grid order). Null when the goal is unreachable.
     */
    public static function best(array $payload): ?array
    {
        $best = null;
        $opt = $payload['goal']['optimize'] ?? null;
        foreach (self::grid($payload['controls']) as $combo) {
            $run = self::run($payload['model'], $payload['params'] ?? [], $combo, (int) $payload['steps']);
            if (! self::meets($payload['goal'], $run['metrics'])) {
                continue;
            }
            if ($opt === null) {
                return $combo;
            }
            $better = $best === null || ($opt['direction'] === 'min' ? $combo[$opt['control']] < $best[$opt['control']] : $combo[$opt['control']] > $best[$opt['control']]);
            if ($better) {
                $best = $combo;
            }
        }

        return $best;
    }
}
