<?php

namespace App\Domain\Exercise\Level4;

/**
 * Solvers of the `diagram` exercise type: shortest grid path through waypoints, polyomino placement into a board's
 * hole, weighted shortest path and minimum node cut in a graph. Deterministic; payloads are data, the client draws
 * them as SVG (resources/js/components/exercises/DiagramExercise.vue).
 */
class DiagramSolver
{
    /* ---------- grid_path ---------- */

    /** @return ?list<array{0: int, 1: int}> shortest path start → waypoints (in order) → goal */
    public static function gridPath(array $p): ?array
    {
        $stops = array_merge([$p['start']], $p['must_visit'] ?? [], [$p['goal']]);
        $path = [$p['start']];
        for ($k = 0; $k + 1 < count($stops); $k++) {
            $leg = self::bfs($p, $stops[$k], $stops[$k + 1]);
            if ($leg === null) {
                return null;
            }
            $path = array_merge($path, array_slice($leg, 1));
        }

        return $path;
    }

    private static function bfs(array $p, array $from, array $to): ?array
    {
        $walls = [];
        foreach ($p['walls'] ?? [] as [$r, $c]) {
            $walls["{$r},{$c}"] = true;
        }
        $queue = [[$from]];
        $seen = ["{$from[0]},{$from[1]}" => true];
        while ($queue) {
            $path = array_shift($queue);
            [$r, $c] = end($path);
            if ($r === $to[0] && $c === $to[1]) {
                return $path;
            }
            foreach ([[-1, 0], [0, 1], [1, 0], [0, -1]] as [$dr, $dc]) {
                [$nr, $nc] = [$r + $dr, $c + $dc];
                $key = "{$nr},{$nc}";
                if ($nr < 0 || $nc < 0 || $nr >= $p['rows'] || $nc >= $p['cols'] || isset($walls[$key]) || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $queue[] = [...$path, [$nr, $nc]];
            }
        }

        return null;
    }

    /** @return array{valid: bool, moves: int, error: ?string} */
    public static function checkGridPath(array $p, array $path): array
    {
        $walls = [];
        foreach ($p['walls'] ?? [] as [$r, $c]) {
            $walls["{$r},{$c}"] = true;
        }
        if (count($path) < 2 || $path[0] != $p['start'] || end($path) != $p['goal']) {
            return ['valid' => false, 'moves' => 0, 'error' => 'El camino debe ir de la salida a la meta.'];
        }
        $visited = [];
        foreach ($path as $k => $cell) {
            [$r, $c] = [(int) $cell[0], (int) $cell[1]];
            if ($r < 0 || $c < 0 || $r >= $p['rows'] || $c >= $p['cols'] || isset($walls["{$r},{$c}"])) {
                return ['valid' => false, 'moves' => 0, 'error' => 'El camino atraviesa un muro o sale del tablero.'];
            }
            if ($k > 0 && abs($r - $path[$k - 1][0]) + abs($c - $path[$k - 1][1]) !== 1) {
                return ['valid' => false, 'moves' => 0, 'error' => 'Cada paso debe ir a una casilla contigua.'];
            }
            $visited[] = "{$r},{$c}";
        }
        // Waypoints in order.
        $pos = 0;
        foreach ($p['must_visit'] ?? [] as [$r, $c]) {
            $found = array_search("{$r},{$c}", array_slice($visited, $pos), true);
            if ($found === false) {
                return ['valid' => false, 'moves' => 0, 'error' => 'Falta pasar por los puntos obligatorios en orden.'];
            }
            $pos += $found;
        }

        return ['valid' => true, 'moves' => count($path) - 1, 'error' => null];
    }

    /* ---------- rotate_fit ---------- */

    /** Cells of the piece rotated clockwise (0/90/180/270), normalised to the origin. */
    public static function rotate(array $cells, int $rotation): array
    {
        $out = $cells;
        for ($k = 0; $k < intdiv(((($rotation % 360) + 360) % 360), 90); $k++) {
            $out = array_map(fn ($c) => [$c[1], -$c[0]], $out);
        }
        $minR = min(array_column($out, 0));
        $minC = min(array_column($out, 1));
        $out = array_map(fn ($c) => [$c[0] - $minR, $c[1] - $minC], $out);
        usort($out, fn ($a, $b) => $a <=> $b);

        return $out;
    }

    public static function fits(array $p, int $rotation, int $row, int $col): bool
    {
        $filled = [];
        foreach ($p['board']['filled'] ?? [] as [$r, $c]) {
            $filled["{$r},{$c}"] = true;
        }
        $hole = [];
        for ($r = 0; $r < $p['board']['rows']; $r++) {
            for ($c = 0; $c < $p['board']['cols']; $c++) {
                if (! isset($filled["{$r},{$c}"])) {
                    $hole["{$r},{$c}"] = true;
                }
            }
        }
        $placed = [];
        foreach (self::rotate($p['piece'], $rotation) as [$r, $c]) {
            $placed[''.($r + $row).','.($c + $col)] = true;
        }

        return count($placed) === count($hole) && array_diff_key($hole, $placed) === [];
    }

    /** @return ?array{rotation: int, row: int, col: int} */
    public static function fitSolution(array $p): ?array
    {
        foreach ([0, 90, 180, 270] as $rotation) {
            for ($r = 0; $r < $p['board']['rows']; $r++) {
                for ($c = 0; $c < $p['board']['cols']; $c++) {
                    if (self::fits($p, $rotation, $r, $c)) {
                        return ['rotation' => $rotation, 'row' => $r, 'col' => $c];
                    }
                }
            }
        }

        return null;
    }

    /* ---------- graph_path / graph_cut ---------- */

    /** @return array<string, array<string, int>> */
    private static function adjacency(array $p, array $removed = []): array
    {
        $adj = [];
        foreach ($p['nodes'] as $n) {
            if (! in_array($n['id'], $removed, true)) {
                $adj[$n['id']] = [];
            }
        }
        foreach ($p['edges'] as $e) {
            if (isset($adj[$e['from']], $adj[$e['to']])) {
                $w = (int) ($e['weight'] ?? 1);
                $adj[$e['from']][$e['to']] = $w;
                $adj[$e['to']][$e['from']] = $w;
            }
        }

        return $adj;
    }

    /** Cost of the cheapest path (Dijkstra) or null when disconnected. */
    public static function shortestCost(array $p, array $removed = []): ?int
    {
        $adj = self::adjacency($p, $removed);
        if (! isset($adj[$p['from']], $adj[$p['to']])) {
            return null;
        }
        $dist = [$p['from'] => 0];
        $done = [];
        while (true) {
            $u = null;
            foreach ($dist as $node => $d) {
                if (! isset($done[$node]) && ($u === null || $d < $dist[$u] || ($d === $dist[$u] && strcmp($node, $u) < 0))) {
                    $u = $node;
                }
            }
            if ($u === null) {
                return null;
            }
            if ($u === $p['to']) {
                return $dist[$u];
            }
            $done[$u] = true;
            foreach ($adj[$u] as $v => $w) {
                if (! isset($dist[$v]) || $dist[$v] > $dist[$u] + $w) {
                    $dist[$v] = $dist[$u] + $w;
                }
            }
        }
    }

    /** One cheapest path (for the solution shown after answering). */
    public static function shortestPath(array $p): ?array
    {
        $adj = self::adjacency($p);
        $best = null;
        $walk = function (array $path, int $cost) use (&$walk, &$best, $adj, $p) {
            $last = end($path);
            if ($best !== null && $cost >= $best[1] && $last !== $p['to']) {
                return;
            }
            if ($last === $p['to']) {
                if ($best === null || $cost < $best[1]) {
                    $best = [$path, $cost];
                }

                return;
            }
            $next = $adj[$last];
            ksort($next);
            foreach ($next as $v => $w) {
                if (! in_array($v, $path, true)) {
                    $walk([...$path, $v], $cost + $w);
                }
            }
        };
        $walk([$p['from']], 0);

        return $best[0] ?? null;
    }

    /** @return array{valid: bool, cost: ?int, error: ?string} */
    public static function checkGraphPath(array $p, array $path): array
    {
        $adj = self::adjacency($p);
        if (count($path) < 2 || $path[0] !== $p['from'] || end($path) !== $p['to']) {
            return ['valid' => false, 'cost' => null, 'error' => 'El recorrido debe empezar y terminar en los nodos indicados.'];
        }
        $cost = 0;
        for ($k = 1; $k < count($path); $k++) {
            if (! isset($adj[$path[$k - 1]][$path[$k]])) {
                return ['valid' => false, 'cost' => null, 'error' => "No hay conexión entre {$path[$k - 1]} y {$path[$k]}."];
            }
            $cost += $adj[$path[$k - 1]][$path[$k]];
        }

        return ['valid' => true, 'cost' => $cost, 'error' => null];
    }

    /** Smallest set of nodes (≤ 3, excluding from/to) whose removal disconnects from and to. */
    public static function minCut(array $p): ?array
    {
        $candidates = array_values(array_filter(array_column($p['nodes'], 'id'), fn ($id) => $id !== $p['from'] && $id !== $p['to']));
        sort($candidates);
        for ($size = 1; $size <= min(3, count($candidates)); $size++) {
            foreach (self::combinations($candidates, $size) as $set) {
                if (self::shortestCost($p, $set) === null) {
                    return $set;
                }
            }
        }

        return null;
    }

    private static function combinations(array $items, int $size): array
    {
        if ($size === 0) {
            return [[]];
        }
        $out = [];
        foreach ($items as $k => $item) {
            foreach (self::combinations(array_slice($items, $k + 1), $size - 1) as $rest) {
                $out[] = [$item, ...$rest];
            }
        }

        return $out;
    }
}
