<?php

namespace App\Domain\Exercise\Level4;

/**
 * `schedule_plan`: the learner orders the tasks; each task, in that order, starts on the first free worker as soon as
 * its dependencies have finished (list scheduling). Same algorithm in resources/js/lib/level4/schedule.ts.
 */
class ListScheduler
{
    /**
     * @param  list<array{id: string, duration: int, deps?: list<string>}>  $tasks
     * @return array{valid: bool, makespan: ?int, slots: list<array{task: string, worker: int, start: int, end: int}>, error: ?string}
     */
    public static function schedule(array $tasks, int $workers, array $order): array
    {
        $byId = [];
        foreach ($tasks as $t) {
            $byId[$t['id']] = $t;
        }
        if (count($order) !== count($byId) || array_diff(array_keys($byId), $order) !== []) {
            return ['valid' => false, 'makespan' => null, 'slots' => [], 'error' => 'Incluye cada tarea exactamente una vez.'];
        }
        $free = array_fill(0, max(1, $workers), 0);
        $end = [];
        $slots = [];
        foreach ($order as $id) {
            $earliest = 0;
            foreach ($byId[$id]['deps'] ?? [] as $dep) {
                if (! isset($end[$dep])) {
                    return ['valid' => false, 'makespan' => null, 'slots' => $slots, 'error' => "«{$id}» va antes de su dependencia «{$dep}»."];
                }
                $earliest = max($earliest, $end[$dep]);
            }
            $worker = array_keys($free, min($free))[0];
            $start = max($free[$worker], $earliest);
            $end[$id] = $start + (int) $byId[$id]['duration'];
            $free[$worker] = $end[$id];
            $slots[] = ['task' => $id, 'worker' => $worker, 'start' => $start, 'end' => $end[$id]];
        }

        return ['valid' => true, 'makespan' => max($end), 'slots' => $slots, 'error' => null];
    }

    /** Best order by exhaustive search over dependency-respecting orders (content keeps n ≤ 8). */
    public static function best(array $tasks, int $workers): ?array
    {
        $ids = array_column($tasks, 'id');
        $deps = array_column($tasks, 'deps', 'id');
        $best = null;
        $walk = function (array $done, array $left) use (&$walk, &$best, $deps, $tasks, $workers) {
            if ($left === []) {
                $r = self::schedule($tasks, $workers, $done);
                if ($r['valid'] && ($best === null || $r['makespan'] < $best['makespan'])) {
                    $best = ['order' => $done, 'makespan' => $r['makespan']];
                }

                return;
            }
            foreach ($left as $k => $id) {
                if (array_diff($deps[$id] ?? [], $done) === []) {
                    $rest = $left;
                    unset($rest[$k]);
                    $walk([...$done, $id], array_values($rest));
                }
            }
        };
        $walk([], $ids);

        return $best;
    }
}
