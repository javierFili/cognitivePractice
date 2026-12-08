<?php

namespace App\Domain\Content;

use App\Support\SeededRandom;

/**
 * Procedural drills for the methods the owner's profile needs most (PERSONALIZED_LEARNING_PLAN.md):
 * planning with dependencies, shortest routes, truth-tellers and liars, rule switching, tables and word problems.
 * Every answer is computed by code (critical path, Dijkstra, brute force), never written by hand.
 * Items come in families: same structure, method, type and difficulty, different data.
 */
class MethodDrillGenerator
{
    public const SEED = 'cognitive-x-method-drills-v1';

    private const NAMES = ['Ana', 'Bruno', 'Carla', 'Diego', 'Elena', 'Fran'];

    private const TASK_SETS = [
        'everyday' => ['comprar materiales', 'pintar paredes', 'montar muebles', 'limpiar', 'colgar cuadros', 'revisar enchufes'],
        'programming' => ['diseñar la base de datos', 'escribir la migración', 'programar la API', 'escribir pruebas', 'revisar el código', 'desplegar'],
        'abstract' => ['tarea A', 'tarea B', 'tarea C', 'tarea D', 'tarea E', 'tarea F'],
    ];

    /** @return array<string, list<array<string, mixed>>> topic code => exercises */
    public function generate(): array
    {
        $r = new SeededRandom(self::SEED);

        return [
            'solve.planning' => $this->planning($r),
            'solve.routes' => $this->routes($r),
            'logic.truth_tellers' => $this->truthTellers($r),
            'instr.rule_switching' => $this->ruleSwitching($r),
            'info.tables' => $this->tables($r),
            'math.word_problems' => $this->wordProblems($r),
        ];
    }

    private function base(string $code, string $type, int $difficulty, int $seconds, string $family, string $context, array $extra): array
    {
        return array_merge([
            'code' => $code, 'type' => $type, 'difficulty' => $difficulty, 'estimated_seconds' => $seconds,
            'family' => $family, 'context' => $context,
            'payload' => [], 'answer_key' => [], 'options' => [], 'hints' => [], 'common_mistakes' => [], 'tags' => ['procedural'],
        ], $extra);
    }

    /** Options with the correct one at a seeded position; keys A–D. */
    private function options(SeededRandom $r, array $correct, array $wrong): array
    {
        $all = $r->shuffle(array_merge([$correct + ['correct' => true]], array_map(fn ($w) => $w + ['correct' => false], $wrong)));
        $keys = ['A', 'B', 'C', 'D', 'E'];

        return array_values(array_map(function ($o, $i) use ($keys) {
            $opt = ['key' => $keys[$i], 'label' => $o['label'], 'correct' => $o['correct']];
            if (! $o['correct']) {
                $opt += ['mistake_tag' => $o['mistake_tag'], 'error_category' => $o['error_category'], 'feedback' => $o['feedback']];
            }

            return $opt;
        }, $all, array_keys($all)));
    }

    // ---------------------------------------------------------------- planning (critical path)

    private function planning(SeededRandom $r): array
    {
        $items = [];
        $n = 0;
        // Families: difficulty 1 = 4 tasks (min total time), 2 = 5 tasks (min total time), 3 = 6 tasks (earliest start).
        foreach ([1 => 4, 2 => 5, 3 => 6] as $difficulty => $count) {
            foreach (range(1, 4) as $v) {
                $context = ['everyday', 'abstract', 'everyday', 'programming'][$v - 1];
                $labels = array_slice(self::TASK_SETS[$context], 0, $count);
                $letters = array_slice(['A', 'B', 'C', 'D', 'E', 'F'], 0, $count);
                $dur = array_map(fn () => $r->int(1, 6), $letters);
                // Random DAG over the order A..F: each task after the first depends on 1–2 earlier tasks.
                $deps = [[]];
                for ($i = 1; $i < $count; $i++) {
                    $pool = range(0, $i - 1);
                    $k = $i >= 2 && $r->int(0, 2) === 0 ? 2 : 1;
                    $deps[$i] = array_values(array_slice($r->shuffle($pool), 0, $k));
                    sort($deps[$i]);
                }
                // Earliest finish = duration + max(earliest finish of dependencies).
                $finish = [];
                foreach ($letters as $i => $_) {
                    $start = $deps[$i] ? max(array_map(fn ($d) => $finish[$d], $deps[$i])) : 0;
                    $finish[$i] = $start + $dur[$i];
                }
                $lines = [];
                foreach ($letters as $i => $l) {
                    $after = $deps[$i] ? ' (después de '.implode(' y ', array_map(fn ($d) => $letters[$d], $deps[$i])).')' : ' (sin requisitos)';
                    $lines[] = "{$l}: {$labels[$i]}, {$dur[$i]} h{$after}";
                }
                $sumAll = array_sum($dur);
                $n++;
                $askStart = $difficulty === 3;
                $target = $count - 1;
                $value = $askStart ? $finish[$target] - $dur[$target] : max($finish);
                $question = $askStart
                    ? "Si las tareas sin dependencia entre sí pueden hacerse a la vez, ¿cuántas horas después del inicio puede empezar como pronto la tarea {$letters[$target]}?"
                    : 'Si las tareas sin dependencia entre sí pueden hacerse a la vez, ¿cuál es el tiempo mínimo, en horas, para terminarlo todo?';
                $steps = ['Haz una tabla con cada tarea, su duración y sus requisitos.'];
                foreach ($letters as $i => $l) {
                    $s = $deps[$i] ? max(array_map(fn ($d) => $finish[$d], $deps[$i])) : 0;
                    $steps[] = "{$l}: empieza en {$s} (".($deps[$i] ? 'cuando terminan '.implode(' y ', array_map(fn ($d) => $letters[$d], $deps[$i])) : 'al inicio').") y termina en {$finish[$i]}.";
                }
                $steps[] = $askStart ? "{$letters[$target]} puede empezar en {$value} h." : "El final más tardío es {$value} h: ese es el tiempo mínimo (camino crítico).";
                $items[] = $this->base(sprintf('proc-solve-plan-%03d', $n), 'numeric', $difficulty, 90 + 30 * $difficulty, "proc-solve-planning-f{$difficulty}", $context, [
                    'learning_objective' => $askStart ? 'Calcular el inicio más temprano de una tarea en un plan con dependencias.' : 'Calcular la duración mínima de un plan con dependencias (camino crítico).',
                    'instructions' => 'Escribe solo el número de horas.',
                    'prompt' => "Plan de trabajo:\n".implode("\n", $lines)."\n\n{$question}",
                    'answer_key' => ['value' => $value, 'tolerance' => 0.001],
                    'hints' => ['Calcula para cada tarea cuándo puede empezar: cuando han terminado TODAS sus tareas previas.', 'El inicio de una tarea es el máximo de los finales de sus requisitos, no la suma.'],
                    'explanation' => 'Método: recorre las tareas en orden y calcula inicio y fin de cada una. El inicio es el máximo de los finales de sus requisitos. '.($askStart
                        ? "La tarea {$letters[$target]} puede empezar en {$value} h."
                        : "El fin más tardío ({$value} h) es la duración mínima; sumar todas las duraciones ({$sumAll} h) ignora que hay tareas en paralelo."),
                    'solution_steps' => $steps,
                    'common_mistakes' => ['Sumar todas las duraciones como si nada pudiera hacerse en paralelo.', 'Tomar el final de un solo requisito en lugar del máximo de todos.'],
                    'tags' => ['procedural', 'planificación', 'dependencias'],
                ]);
            }
        }

        return $items;
    }

    // ---------------------------------------------------------------- routes (shortest path)

    private function routes(SeededRandom $r): array
    {
        $items = [];
        $n = 0;
        $places = [
            'everyday' => ['Casa', 'Mercado', 'Parque', 'Banco', 'Escuela', 'Oficina'],
            'programming' => ['Cliente', 'CDN', 'Balanceador', 'API', 'Caché', 'BD'],
            'abstract' => ['P', 'Q', 'R', 'S', 'T', 'U'],
        ];
        foreach ([1 => 4, 2 => 5, 3 => 6] as $difficulty => $count) {
            $made = 0;
            $guard = 0;
            while ($made < 4 && $guard++ < 200) {
                $context = ['everyday', 'abstract', 'everyday', 'programming'][$made];
                $nodes = array_slice($places[$context], 0, $count);
                $edges = [];
                // Path backbone so that the graph is connected, plus random extra edges.
                for ($i = 1; $i < $count; $i++) {
                    $edges[] = [$r->int(0, $i - 1), $i, $r->int(1, 9)];
                }
                for ($e = 0; $e < $count - 1; $e++) {
                    $a = $r->int(0, $count - 1);
                    $b = $r->int(0, $count - 1);
                    if ($a !== $b && ! $this->hasEdge($edges, $a, $b)) {
                        $edges[] = [min($a, $b), max($a, $b), $r->int(1, 9)];
                    }
                }
                [$dist, $prev] = $this->dijkstra($count, $edges, 0);
                $target = $count - 1;
                $direct = $this->edgeCost($edges, 0, $target);
                $greedy = $this->greedyCost($count, $edges, 0, $target);
                // Keep only graphs where the method matters (greedy or direct differ from the optimum) from difficulty 2.
                if ($difficulty >= 2 && $greedy === $dist[$target] && ($direct === null || $direct === $dist[$target])) {
                    continue;
                }
                $made++;
                $n++;
                $path = [$target];
                while ($path[0] !== 0) {
                    array_unshift($path, $prev[$path[0]]);
                }
                $pathText = implode(' → ', array_map(fn ($i) => $nodes[$i], $path));
                $lines = array_map(fn ($e) => "{$nodes[$e[0]]} — {$nodes[$e[1]]}: {$e[2]}", $edges);
                $unit = $context === 'programming' ? 'ms' : 'min';
                $items[] = $this->base(sprintf('proc-solve-route-%03d', $n), 'numeric', $difficulty, 90 + 30 * $difficulty, "proc-solve-routes-f{$difficulty}", $context, [
                    'learning_objective' => 'Encontrar el camino de coste mínimo probando rutas de forma sistemática.',
                    'instructions' => 'Escribe solo el coste mínimo.',
                    'prompt' => "Conexiones (se pueden recorrer en ambos sentidos) y su coste en {$unit}:\n".implode("\n", $lines)."\n\n¿Cuál es el coste mínimo para ir de {$nodes[0]} a {$nodes[$target]}?",
                    'answer_key' => ['value' => $dist[$target], 'tolerance' => 0.001],
                    'hints' => ["Anota junto a cada lugar el menor coste conocido desde {$nodes[0]} y actualízalo cuando encuentres un camino mejor.", 'El camino más corto en número de tramos no tiene por qué ser el más barato.'],
                    'explanation' => "Método: etiqueta cada lugar con su menor coste desde el origen, empezando por el más cercano, y actualiza las etiquetas de sus vecinos. El mejor camino es {$pathText}, con coste {$dist[$target]}."
                        .($direct !== null && $direct !== $dist[$target] ? " La conexión directa cuesta {$direct}." : ''),
                    'solution_steps' => [
                        "Empieza con coste 0 en {$nodes[0]} y ∞ en los demás.",
                        'Toma el lugar sin cerrar de menor coste y actualiza sus vecinos (coste actual + tramo).',
                        'Repite hasta cerrar el destino.',
                        "Camino: {$pathText} = {$dist[$target]}.",
                    ],
                    'common_mistakes' => ['Elegir siempre el tramo más barato desde el lugar actual (estrategia voraz).', 'Quedarse con la ruta de menos tramos.'],
                    'tags' => ['procedural', 'rutas', 'grafos'],
                ]);
            }
        }

        return $items;
    }

    private function hasEdge(array $edges, int $a, int $b): bool
    {
        foreach ($edges as $e) {
            if (($e[0] === $a && $e[1] === $b) || ($e[0] === $b && $e[1] === $a)) {
                return true;
            }
        }

        return false;
    }

    private function edgeCost(array $edges, int $a, int $b): ?int
    {
        foreach ($edges as $e) {
            if (($e[0] === $a && $e[1] === $b) || ($e[0] === $b && $e[1] === $a)) {
                return $e[2];
            }
        }

        return null;
    }

    /** @return array{0: array<int, int>, 1: array<int, int>} */
    private function dijkstra(int $count, array $edges, int $source): array
    {
        $dist = array_fill(0, $count, PHP_INT_MAX);
        $prev = array_fill(0, $count, -1);
        $done = [];
        $dist[$source] = 0;
        for ($k = 0; $k < $count; $k++) {
            $u = null;
            foreach ($dist as $i => $d) {
                if (! isset($done[$i]) && $d !== PHP_INT_MAX && ($u === null || $d < $dist[$u])) {
                    $u = $i;
                }
            }
            if ($u === null) {
                break;
            }
            $done[$u] = true;
            foreach ($edges as [$a, $b, $w]) {
                foreach ([[$a, $b], [$b, $a]] as [$x, $y]) {
                    if ($x === $u && $dist[$y] > $dist[$u] + $w) {
                        $dist[$y] = $dist[$u] + $w;
                        $prev[$y] = $u;
                    }
                }
            }
        }

        return [$dist, $prev];
    }

    /** Cost of always taking the cheapest unvisited edge (to show why the method matters); null if stuck. */
    private function greedyCost(int $count, array $edges, int $source, int $target): ?int
    {
        $at = $source;
        $visited = [$source => true];
        $cost = 0;
        while ($at !== $target) {
            $best = null;
            foreach ($edges as [$a, $b, $w]) {
                foreach ([[$a, $b], [$b, $a]] as [$x, $y]) {
                    if ($x === $at && ! isset($visited[$y]) && ($best === null || $w < $best[1])) {
                        $best = [$y, $w];
                    }
                }
            }
            if ($best === null) {
                return null;
            }
            [$at, $w] = $best;
            $visited[$at] = true;
            $cost += $w;
        }

        return $cost;
    }

    // ---------------------------------------------------------------- truth-tellers and liars (brute force)

    private function truthTellers(SeededRandom $r): array
    {
        $items = [];
        $n = 0;
        // Statement templates: [text, evaluator(assignment, speaker, other)].
        $templates = [
            fn ($s, $o, $names) => ["{$names[$o]} miente.", fn ($a) => ! $a[$o]],
            fn ($s, $o, $names) => ["{$names[$o]} dice la verdad.", fn ($a) => $a[$o]],
            fn ($s, $o, $names) => ["{$names[$o]} y yo somos del mismo tipo.", fn ($a) => $a[$s] === $a[$o]],
            fn ($s, $o, $names) => ["{$names[$o]} y yo somos de tipos distintos.", fn ($a) => $a[$s] !== $a[$o]],
            fn ($s, $o, $names) => ["Al menos uno de nosotros dos ({$names[$s]} o {$names[$o]}) miente.", fn ($a) => ! $a[$s] || ! $a[$o]],
            fn ($s, $o, $names) => ["Los dos ({$names[$s]} y {$names[$o]}) mentimos.", fn ($a) => ! $a[$s] && ! $a[$o]],
        ];
        foreach ([1 => 2, 2 => 3, 3 => 3] as $difficulty => $people) {
            $made = 0;
            $guard = 0;
            while ($made < 4 && $guard++ < 500) {
                $names = array_slice($r->shuffle(self::NAMES), 0, $people);
                $statements = [];
                $speakers = $difficulty === 3 ? range(0, $people - 1) : array_slice(range(0, $people - 1), 0, $people === 2 ? 2 : 2);
                foreach ($speakers as $s) {
                    $o = $r->pick(array_values(array_diff(range(0, $people - 1), [$s])));
                    $statements[] = [$s, ...$r->pick($templates)($s, $o, $names)];
                }
                // Brute force: a truth-teller's statement is true, a liar's statement is false.
                $solutions = [];
                foreach (range(0, 2 ** $people - 1) as $mask) {
                    $a = array_map(fn ($i) => (bool) ($mask >> $i & 1), range(0, $people - 1));
                    $ok = true;
                    foreach ($statements as [$s, , $eval]) {
                        if ($eval($a) !== $a[$s]) {
                            $ok = false;
                        }
                    }
                    if ($ok) {
                        $solutions[] = $a;
                    }
                }
                if (count($solutions) !== 1) {
                    continue;
                }
                $made++;
                $n++;
                $solution = $solutions[0];
                $describe = fn (array $a) => implode(', ', array_map(fn ($i) => $names[$i].' '.($a[$i] ? 'dice la verdad' : 'miente'), range(0, $people - 1)));
                $wrongAssignments = [];
                foreach (range(0, 2 ** $people - 1) as $mask) {
                    $a = array_map(fn ($i) => (bool) ($mask >> $i & 1), range(0, $people - 1));
                    if ($a !== $solution) {
                        $wrongAssignments[] = $a;
                    }
                }
                $wrongAssignments = array_slice($r->shuffle($wrongAssignments), 0, 3);
                $wrong = array_map(function ($a) use ($statements, $describe, $names) {
                    foreach ($statements as [$s, $text, $eval]) {
                        if ($eval($a) !== $a[$s]) {
                            $contradiction = "Si {$names[$s]} ".($a[$s] ? 'dijera la verdad' : 'mintiera').", su frase «{$text}» tendría que ser ".($a[$s] ? 'verdadera' : 'falsa').', y con esta asignación no lo es.';
                            break;
                        }
                    }

                    return ['label' => $describe($a), 'mistake_tag' => 'inconsistent_assignment', 'error_category' => 'reasoning',
                        'feedback' => ($contradiction ?? 'Esta asignación contradice alguna frase.').' Comprueba cada frase con cada supuesto.'];
                }, $wrongAssignments);
                $lines = array_map(fn ($st) => "{$names[$st[0]]} dice: «{$st[1]}»", $statements);
                $checks = array_map(fn ($st) => "{$names[$st[0]]} ".($solution[$st[0]] ? 'dice la verdad: su frase es verdadera' : 'miente: su frase es falsa').'.', $statements);
                $items[] = $this->base(sprintf('proc-logic-tell-%03d', $n), 'single_choice', $difficulty, 60 + 45 * $difficulty, "proc-logic-truth-tellers-f{$difficulty}", 'abstract', [
                    'learning_objective' => 'Resolver un problema de veraces y mentirosos probando supuestos y buscando contradicciones.',
                    'instructions' => 'En esta isla cada persona siempre dice la verdad o siempre miente.',
                    'prompt' => implode("\n", $lines)."\n\n¿Quién dice la verdad y quién miente?",
                    'options' => $this->options($r, ['label' => $describe($solution)], $wrong),
                    'hints' => ["Supón que {$names[0]} dice la verdad y deduce qué tendrían que ser los demás.", 'Si un supuesto lleva a una contradicción, el supuesto contrario es el correcto. Comprueba siempre todas las frases.'],
                    'explanation' => 'Método: prueba cada supuesto (o haz una tabla con todas las combinaciones) y descarta las que contradicen alguna frase. Solo queda una: '.$describe($solution).'.',
                    'solution_steps' => array_merge(['Haz una tabla con las '.(2 ** $people).' combinaciones posibles.', 'En cada fila, la frase de quien dice la verdad debe ser verdadera y la de quien miente, falsa.'], $checks, ['Solo una fila es coherente: '.$describe($solution).'.']),
                    'common_mistakes' => ['Comprobar solo la primera frase.', 'Pensar que quien miente dice lo contrario palabra por palabra en lugar de que su frase es falsa.'],
                    'tags' => ['procedural', 'lógica', 'veraces y mentirosos'],
                ]);
            }
        }

        return $items;
    }

    // ---------------------------------------------------------------- rule switching

    private function ruleSwitching(SeededRandom $r): array
    {
        $items = [];
        $n = 0;
        $rule1 = fn (int $x) => $x % 2 === 0 ? 'P' : 'I';
        $rule2 = fn (int $x) => $x > 5 ? 'G' : 'C';
        foreach ([1 => [5, 1], 2 => [7, 2], 3 => [9, 3]] as $difficulty => [$length, $switches]) {
            foreach (range(1, 4) as $v) {
                $numbers = array_map(fn () => $r->int(1, 9), range(1, $length));
                $positions = array_slice($r->shuffle(range(1, $length - 1)), 0, $switches);
                sort($positions);
                $render = [];
                $correct = [];
                $onlyFirst = [];
                $late = [];
                $useFirst = true;
                $lateFirst = true;
                $pendingLate = false;
                foreach ($numbers as $i => $x) {
                    if (in_array($i, $positions, true)) {
                        $render[] = '↻';
                        $useFirst = ! $useFirst;
                        $pendingLate = true;
                    } elseif ($pendingLate) {
                        $pendingLate = false;
                    }
                    $render[] = (string) $x;
                    $correct[] = $useFirst ? $rule1($x) : $rule2($x);
                    $onlyFirst[] = $rule1($x);
                    // Switching one number late: the first number after each ↻ still uses the previous rule.
                    $late[] = in_array($i, $positions, true) ? ($lateFirst ? $rule1($x) : $rule2($x)) : ($useFirst ? $rule1($x) : $rule2($x));
                    $lateFirst = $useFirst;
                }
                $n++;
                $join = fn (array $l) => implode(' ', $l);
                $wrongs = [];
                foreach ([[$onlyFirst, 'ignored_rule_switch', 'attention', 'Aplicaste siempre la regla de paridad: cada ↻ cambia de regla.'],
                    [$late, 'late_rule_switch', 'procedural', 'Cambiaste de regla un número tarde: el cambio se aplica ya al número que sigue a ↻.'],
                    [array_map(fn ($x) => $rule2($x), $numbers), 'wrong_starting_rule', 'interpretation', 'Empezaste con la regla de tamaño: la secuencia empieza con la regla de paridad.']] as [$seq, $tag, $cat, $fb]) {
                    if ($seq !== $correct && ! in_array($join($seq), array_column($wrongs, 'label'), true)) {
                        $wrongs[] = ['label' => $join($seq), 'mistake_tag' => $tag, 'error_category' => $cat, 'feedback' => $fb];
                    }
                }
                if (count($wrongs) < 2) {
                    // Fallback distractor: flip the last letter.
                    $alt = $correct;
                    $last = count($alt) - 1;
                    $alt[$last] = ['P' => 'I', 'I' => 'P', 'G' => 'C', 'C' => 'G'][$alt[$last]];
                    $wrongs[] = ['label' => $join($alt), 'mistake_tag' => 'last_item_wrong', 'error_category' => 'attention', 'feedback' => 'Revisa el último número con la regla vigente en ese momento.'];
                }
                $trace = [];
                $useFirst = true;
                foreach ($numbers as $i => $x) {
                    if (in_array($i, $positions, true)) {
                        $useFirst = ! $useFirst;
                        $trace[] = '↻ cambio a la regla de '.($useFirst ? 'paridad' : 'tamaño').'.';
                    }
                    $trace[] = "{$x} → ".($useFirst ? $rule1($x) : $rule2($x));
                }
                $items[] = $this->base(sprintf('proc-instr-switch-%03d', $n), 'single_choice', $difficulty, 45 + 20 * $difficulty, "proc-instr-rule-switching-f{$difficulty}", 'abstract', [
                    'learning_objective' => 'Aplicar dos reglas alternando entre ellas cuando lo indica una señal.',
                    'instructions' => "Regla de paridad: par → P, impar → I. Regla de tamaño: mayor que 5 → G, 5 o menos → C.\nEmpieza con la regla de paridad. Cada vez que aparece ↻ cambias a la otra regla.",
                    'prompt' => 'Secuencia: '.implode(' ', $render)."\n\n¿Qué letras escribes?",
                    'options' => $this->options($r, ['label' => $join($correct)], array_slice($wrongs, 0, 3)),
                    'hints' => ['Antes de cada número, escribe qué regla está vigente.', 'El cambio se aplica al número que viene justo después de ↻.'],
                    'explanation' => 'Método: lleva por escrito la regla vigente y cámbiala en cada ↻. Resultado: '.$join($correct).'.',
                    'solution_steps' => array_merge(['Regla vigente al empezar: paridad.'], $trace),
                    'common_mistakes' => ['Olvidar un cambio de regla.', 'Aplicar el cambio un número tarde.'],
                    'tags' => ['procedural', 'instrucciones', 'cambio de regla'],
                ]);
            }
        }

        return $items;
    }

    // ---------------------------------------------------------------- tables

    private function tables(SeededRandom $r): array
    {
        $items = [];
        $n = 0;
        $sets = [
            ['everyday', 'Ventas de una tienda (unidades)', ['Pan', 'Leche', 'Fruta', 'Café']],
            ['programming', 'Peticiones por servicio (miles al día)', ['auth', 'pagos', 'catálogo', 'búsqueda']],
            ['everyday', 'Visitantes de un museo (cientos)', ['Sala A', 'Sala B', 'Sala C', 'Sala D']],
            ['abstract', 'Valores de las series', ['Serie 1', 'Serie 2', 'Serie 3', 'Serie 4']],
        ];
        // Family f1 (difficulty 1): total of a column. Family f2 (difficulty 2): biggest percentage increase
        // (distractor: biggest absolute increase). Family f3 (difficulty 3): percentage change of the total.
        foreach ([1, 2, 3] as $difficulty) {
            foreach ($sets as $v => [$context, $title, $rows]) {
                $before = array_map(fn () => $r->int(4, 40) * 5, $rows);
                $after = $before;
                $guard = 0;
                do {
                    $after = array_map(fn ($b) => max(5, $b + $r->int(-6, 18) * 5), $before);
                    $pct = array_map(fn ($b, $a) => ($a - $b) / $b, $before, $after);
                    $abs = array_map(fn ($b, $a) => $a - $b, $before, $after);
                    $bestPct = array_keys($pct, max($pct))[0];
                    $bestAbs = array_keys($abs, max($abs))[0];
                    $uniquePct = count(array_keys($pct, max($pct))) === 1;
                } while ($difficulty === 2 && ($bestPct === $bestAbs || ! $uniquePct) && $guard++ < 200);
                $n++;
                $table = "{$title}\n".str_pad('', 0).'Fila | Antes | Después'."\n".implode("\n", array_map(fn ($row, $b, $a) => "{$row} | {$b} | {$a}", $rows, $before, $after));
                $family = "proc-info-tables-f{$difficulty}";
                if ($difficulty === 1) {
                    $total = array_sum($after);
                    $items[] = $this->base(sprintf('proc-info-table-%03d', $n), 'numeric', 1, 60, $family, $context, [
                        'learning_objective' => 'Leer una tabla y operar con la columna correcta.',
                        'instructions' => 'Escribe solo el número.',
                        'prompt' => "{$table}\n\n¿Cuál es el total de la columna «Después»?",
                        'answer_key' => ['value' => $total, 'tolerance' => 0.001],
                        'hints' => ['Localiza primero la columna que te piden; ignora la otra.'],
                        'explanation' => 'Método: identifica la columna pedida y suma sus valores: '.implode(' + ', $after)." = {$total}.",
                        'solution_steps' => ['Columna pedida: «Después».', 'Suma: '.implode(' + ', $after)." = {$total}."],
                        'common_mistakes' => ['Sumar la columna «Antes».', 'Saltarse una fila.'],
                        'tags' => ['procedural', 'tablas'],
                    ]);
                } elseif ($difficulty === 2) {
                    $wrong = [['label' => $rows[$bestAbs], 'mistake_tag' => 'absolute_instead_of_relative', 'error_category' => 'interpretation',
                        'feedback' => 'Esa fila tiene el mayor aumento absoluto, pero la pregunta es por el aumento en porcentaje respecto a su valor inicial.']];
                    foreach (array_keys($rows) as $i) {
                        if ($i !== $bestPct && $i !== $bestAbs && count($wrong) < 3) {
                            $wrong[] = ['label' => $rows[$i], 'mistake_tag' => 'percentage_misread', 'error_category' => 'procedural',
                                'feedback' => 'Calcula (después − antes) / antes para cada fila y compáralos.'];
                        }
                    }
                    $items[] = $this->base(sprintf('proc-info-table-%03d', $n), 'single_choice', 2, 90, $family, $context, [
                        'learning_objective' => 'Distinguir aumento absoluto y aumento porcentual al leer una tabla.',
                        'instructions' => 'Elige una opción.',
                        'prompt' => "{$table}\n\n¿Qué fila creció más en porcentaje?",
                        'options' => $this->options($r, ['label' => $rows[$bestPct]], $wrong),
                        'hints' => ['Para cada fila calcula (después − antes) / antes.', 'No compares las diferencias absolutas: compara cada aumento con su valor inicial.'],
                        'explanation' => 'Método: añade una columna con el cambio relativo de cada fila. '.implode('; ', array_map(fn ($row, $p) => "{$row}: ".round($p * 100, 1).' %', $rows, $pct)).". Gana {$rows[$bestPct]}.",
                        'solution_steps' => array_merge(['Añade una columna «cambio %» = (después − antes) / antes × 100.'], array_map(fn ($row, $b, $a, $p) => "{$row}: ({$a} − {$b}) / {$b} = ".round($p * 100, 1).' %', $rows, $before, $after, $pct), ["Mayor porcentaje: {$rows[$bestPct]}."]),
                        'common_mistakes' => ['Elegir la fila con el mayor aumento absoluto.'],
                        'tags' => ['procedural', 'tablas', 'porcentajes'],
                    ]);
                } else {
                    $tb = array_sum($before);
                    $ta = array_sum($after);
                    $value = round(($ta - $tb) / $tb * 100, 1);
                    $items[] = $this->base(sprintf('proc-info-table-%03d', $n), 'numeric', 3, 120, $family, $context, [
                        'learning_objective' => 'Calcular el cambio porcentual de un total a partir de una tabla.',
                        'instructions' => 'Escribe el porcentaje con un decimal (sin el símbolo %). Usa signo menos si baja.',
                        'prompt' => "{$table}\n\n¿En qué porcentaje cambió el total?",
                        'payload' => ['unit' => '%'],
                        'answer_key' => ['value' => $value, 'tolerance' => 0.051],
                        'hints' => ['Primero calcula los dos totales; después, el cambio relativo.', 'No promedies los porcentajes de cada fila: pesan distinto.'],
                        'explanation' => "Método: totales primero. Antes {$tb}, después {$ta}. Cambio: ({$ta} − {$tb}) / {$tb} × 100 = {$value} %.",
                        'solution_steps' => ['Total antes: '.implode(' + ', $before)." = {$tb}.", 'Total después: '.implode(' + ', $after)." = {$ta}.", "Cambio: ({$ta} − {$tb}) / {$tb} × 100 = {$value} %."],
                        'common_mistakes' => ['Promediar los porcentajes de las filas.', 'Dividir entre el total final.'],
                        'tags' => ['procedural', 'tablas', 'porcentajes'],
                    ]);
                }
            }
        }

        return $items;
    }

    // ---------------------------------------------------------------- word problems

    private function wordProblems(SeededRandom $r): array
    {
        $items = [];
        $n = 0;
        foreach (range(1, 4) as $v) {
            // f1: sharing where one part is k times the other.
            $k = $r->int(2, 4);
            $small = $r->int(5, 25);
            $total = $small * (1 + $k);
            [$who, $what] = [['Lucía', 'Marcos'], ['el equipo A', 'el equipo B'], ['Sara', 'Pablo'], ['la sede norte', 'la sede sur']][$v - 1];
            $n++;
            $items[] = $this->base(sprintf('proc-math-word-%03d', $n), 'numeric', 1, 90, 'proc-math-word-problems-f1', $v === 4 ? 'abstract' : 'everyday', [
                'learning_objective' => 'Plantear y resolver un reparto en el que una parte es k veces la otra.',
                'instructions' => 'Escribe solo el número.',
                'prompt' => "Entre {$who} y {$what} hay {$total} unidades. {$what} tiene {$k} veces lo que tiene {$who}. ¿Cuántas tiene {$who}?",
                'answer_key' => ['value' => $small, 'tolerance' => 0.001, 'expression' => "{$total}/".(1 + $k)],
                'hints' => ["Llama x a lo de {$who}. ¿Cuánto tiene entonces {$what}?", 'x + '.$k.'x = '.$total.'.'],
                'explanation' => "Método datos → incógnita → ecuación. Incógnita: x = lo de {$who}. Entonces {$what} tiene {$k}x y x + {$k}x = {$total}, es decir ".(1 + $k)."x = {$total} y x = {$small}. Comprobación: {$small} + ".($k * $small)." = {$total}.",
                'solution_steps' => ["Incógnita: x (lo de {$who}).", "{$what}: {$k}x.", "Ecuación: x + {$k}x = {$total} → ".(1 + $k)."x = {$total}.", "x = {$small}.", "Comprueba: {$small} + ".($k * $small)." = {$total}."],
                'common_mistakes' => ["Dividir {$total} entre {$k} en lugar de entre ".(1 + $k).'.'],
                'tags' => ['procedural', 'problemas verbales'],
            ]);

            // f2: ages in x years.
            // parent + y = m·(child + y), with a realistic age gap of 20–40 years.
            do {
                $child = $r->int(3, 12);
                $m = $r->int(2, 3);
                $years = $r->int(2, 10);
                $parent = $m * ($child + $years) - $years;
            } while ($parent - $child < 20 || $parent - $child > 40);
            $n++;
            $items[] = $this->base(sprintf('proc-math-word-%03d', $n), 'numeric', 2, 120, 'proc-math-word-problems-f2', 'everyday', [
                'learning_objective' => 'Resolver problemas de edades con una tabla de «ahora» y «dentro de x años».',
                'instructions' => 'Escribe solo el número de años.',
                'prompt' => "Una madre tiene {$parent} años y su hijo {$child}. ¿Dentro de cuántos años la edad de la madre será {$m} veces la del hijo?",
                'answer_key' => ['value' => $years, 'tolerance' => 0.001],
                'hints' => ['Haz una tabla con dos columnas: ahora y dentro de x años. Los dos suman x.', "{$parent} + x = {$m}·({$child} + x)."],
                'explanation' => "Método: tabla de edades. Dentro de x años: madre {$parent} + x, hijo {$child} + x. Ecuación: {$parent} + x = {$m}({$child} + x) → x = {$years}. Comprobación: ".($parent + $years).' = '.$m.' × '.($child + $years).'.',
                'solution_steps' => ['Tabla: ahora (madre '.$parent.', hijo '.$child.'); dentro de x años (madre '.$parent.' + x, hijo '.$child.' + x).', "Ecuación: {$parent} + x = {$m}({$child} + x).", "Despeja: {$parent} − ".($m * $child).' = '.($m - 1)."x → x = {$years}.", 'Comprueba: '.($parent + $years).' = '.$m.' × '.($child + $years).'.'],
                'common_mistakes' => ['Sumar x solo a una de las dos edades.'],
                'tags' => ['procedural', 'problemas verbales', 'edades'],
            ]);

            // f3: two travellers meeting (speeds add up).
            $v1 = $r->int(3, 9) * 10;
            $v2 = $r->int(3, 9) * 10;
            $hours = $r->pick([1, 2, 3, 0.5, 1.5]);
            $distance = ($v1 + $v2) * $hours;
            $n++;
            $items[] = $this->base(sprintf('proc-math-word-%03d', $n), 'numeric', 2, 120, 'proc-math-word-problems-f3', 'everyday', [
                'learning_objective' => 'Resolver un problema de encuentro sumando velocidades.',
                'instructions' => 'Escribe el tiempo en horas (puedes usar decimales).',
                'prompt' => "Dos coches salen a la vez de dos ciudades separadas {$distance} km, uno hacia el otro, a {$v1} km/h y {$v2} km/h. ¿Cuántas horas tardan en encontrarse?",
                'answer_key' => ['value' => $hours, 'tolerance' => 0.001, 'expression' => "{$distance}/".($v1 + $v2)],
                'hints' => ['Cada hora la distancia entre ellos se reduce en la suma de las dos velocidades.'],
                'explanation' => "Método: velocidad de acercamiento = {$v1} + {$v2} = ".($v1 + $v2)." km/h. Tiempo = {$distance} / ".($v1 + $v2)." = {$hours} h.",
                'solution_steps' => ['Velocidad de acercamiento: '.($v1 + $v2).' km/h.', "Tiempo: {$distance} / ".($v1 + $v2)." = {$hours} h.", 'Comprueba: '.($v1 * $hours).' + '.($v2 * $hours)." = {$distance} km."],
                'common_mistakes' => ['Restar las velocidades (eso sirve cuando van en el mismo sentido).'],
                'tags' => ['procedural', 'problemas verbales', 'velocidad'],
            ]);
        }

        return $items;
    }
}
