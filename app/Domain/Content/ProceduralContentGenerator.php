<?php

namespace App\Domain\Content;

use App\Support\SeededRandom;

/**
 * Deterministic drills that complement the hand-written bank (never replace it). Same seed → same items,
 * so re-importing is idempotent. Every item passes the same ExerciseDefinitionValidator as seed content.
 *
 * @return array<string, list<array>> topic code => exercise definitions
 */
class ProceduralContentGenerator
{
    public const SEED = 'cognitive-x-procedural-v1';

    public function generate(): array
    {
        $r = new SeededRandom(self::SEED);

        $legacy = [
            'wm.digit_span' => $this->digitSpan($r),
            'wm.reverse_span' => $this->reverseSpan($r),
            'math.arithmetic' => $this->arithmetic($r),
            'math.fractions' => $this->fractions($r),
            'math.percentages' => $this->percentages($r),
            'logic.truth_tables' => $this->truthEvaluation($r),
            'ps.symbol_matching' => $this->symbolMatching($r),
            'abs.number_patterns' => $this->numberPatterns($r),
        ];

        // Families for the original drills (metadata only: content hashes, and therefore versions, do not change).
        foreach ($legacy as $topic => $items) {
            $legacy[$topic] = array_map(fn (array $e) => $e + [
                'family' => 'proc-'.str_replace(['.', '_'], '-', $topic).'-d'.$e['difficulty'],
                'context' => 'abstract',
            ], $items);
        }

        return array_merge_recursive($legacy, app(MethodDrillGenerator::class)->generate());
    }

    private function base(string $code, string $type, int $difficulty, int $seconds, array $extra): array
    {
        return array_merge([
            'code' => $code, 'type' => $type, 'difficulty' => $difficulty, 'estimated_seconds' => $seconds,
            'payload' => [], 'answer_key' => [], 'options' => [], 'hints' => [], 'common_mistakes' => [], 'tags' => ['procedural'],
        ], $extra);
    }

    private function digitSpan(SeededRandom $r): array
    {
        $items = [];
        foreach (range(1, 14) as $i) {
            $length = 3 + intdiv($i - 1, 2); // 3..9
            $digits = array_map(fn () => (string) $r->int(0, 9), range(1, $length));
            $items[] = $this->base(sprintf('proc-wm-span-%03d', $i), 'memory_recall', min(5, max(1, $length - 3)), 20 + $length * 3, [
                'learning_objective' => "Retener y reproducir en orden una secuencia de {$length} dígitos.",
                'instructions' => 'Memoriza los dígitos mientras se muestran y escríbelos en el mismo orden.',
                'prompt' => "Recuerda esta secuencia de {$length} dígitos.",
                'payload' => ['items' => $digits, 'display_seconds' => max(4, $length), 'ordered' => true],
                'answer_key' => ['items' => $digits],
                'hints' => ['Agrupa los dígitos en bloques de 2 o 3 (como un número de teléfono).'],
                'explanation' => 'La agrupación (chunking) reduce la carga de la memoria de trabajo: recordar 3 bloques es más fácil que 9 elementos sueltos.',
                'solution_steps' => ['Divide la secuencia en bloques de 2–3 dígitos.', 'Repite mentalmente los bloques mientras se muestran.', 'Escribe los bloques en orden.'],
                'common_mistakes' => ['Intentar recordar dígito a dígito sin agrupar.', 'Invertir el orden de dos dígitos contiguos.'],
                'tags' => ['procedural', 'memoria', 'dígitos'],
            ]);
        }

        return $items;
    }

    private function reverseSpan(SeededRandom $r): array
    {
        $items = [];
        $pool = ['A', 'C', 'E', 'H', 'K', 'M', 'P', 'R', 'T', 'X', '2', '3', '4', '5', '6', '7', '8', '9'];
        foreach (range(1, 12) as $i) {
            $length = 3 + intdiv($i - 1, 2); // 3..8
            $seq = array_slice($r->shuffle($pool), 0, $length);
            $items[] = $this->base(sprintf('proc-wm-rev-%03d', $i), 'reverse_sequence', min(5, max(1, $length - 2)), 20 + $length * 4, [
                'learning_objective' => "Manipular mentalmente una secuencia de {$length} elementos invirtiendo su orden.",
                'instructions' => 'Memoriza la secuencia y escríbela en orden inverso (del último al primero).',
                'prompt' => "Memoriza estos {$length} elementos y escríbelos al revés.",
                'payload' => ['items' => $seq, 'display_seconds' => max(4, $length + 1)],
                'answer_key' => ['items' => array_reverse($seq)],
                'hints' => ['Empieza por el último elemento que viste.'],
                'explanation' => 'Invertir exige mantener la secuencia y además operar sobre ella; es más exigente que la repetición directa.',
                'solution_steps' => ['Memoriza la secuencia en bloques.', 'Recorre los bloques desde el final.', 'Escribe cada bloque también invertido.'],
                'common_mistakes' => ['Invertir los bloques pero no los elementos dentro de cada bloque.'],
                'tags' => ['procedural', 'memoria', 'inversa'],
            ]);
        }

        return $items;
    }

    private function arithmetic(SeededRandom $r): array
    {
        $items = [];
        foreach (range(1, 15) as $i) {
            $difficulty = 1 + intdiv($i - 1, 4); // 1..4
            [$expr, $value, $steps] = match ($difficulty) {
                1 => (function () use ($r) {
                    $a = $r->int(12, 99);
                    $b = $r->int(12, 99);

                    return ["{$a} + {$b}", $a + $b, ['Suma las decenas: '.(intdiv($a, 10) * 10).' + '.(intdiv($b, 10) * 10).'.', 'Suma las unidades y combina ambos resultados.']];
                })(),
                2 => (function () use ($r) {
                    $a = $r->int(101, 499);
                    $b = $r->int(25, 99);

                    return ["{$a} − {$b}", $a - $b, ['Resta primero '.(intdiv($b, 10) * 10)." a {$a}.", 'Resta después las unidades restantes.']];
                })(),
                3 => (function () use ($r) {
                    $a = $r->int(12, 49);
                    $b = $r->int(3, 9);

                    return ["{$a} × {$b}", $a * $b, ['Descompón: '.(intdiv($a, 10) * 10)." × {$b} + ".($a % 10)." × {$b}.", 'Suma los productos parciales.']];
                })(),
                default => (function () use ($r) {
                    $b = $r->int(4, 12);
                    $q = $r->int(12, 45);
                    $a = $b * $q;
                    $c = $r->int(5, 30);

                    return ["{$a} ÷ {$b} + {$c}", $q + $c, ["Divide primero (prioridad de operaciones): {$a} ÷ {$b} = {$q}.", "Suma {$c}."]];
                })(),
            };
            $items[] = $this->base(sprintf('proc-math-ari-%03d', $i), 'numeric', $difficulty, 30 + $difficulty * 15, [
                'learning_objective' => 'Calcular mentalmente con estrategias de descomposición.',
                'instructions' => 'Calcula sin calculadora.',
                'prompt' => "¿Cuánto es {$expr}?",
                'answer_key' => ['value' => $value, 'tolerance' => 0, 'expression' => $expr],
                'hints' => ['Descompón los números en decenas y unidades.'],
                'explanation' => "Resultado: {$value}. Descomponer en partes manejables evita errores de acarreo.",
                'solution_steps' => array_merge($steps, ["Resultado: {$value}."]),
                'common_mistakes' => ['Olvidar el acarreo o el préstamo.', 'Ignorar la prioridad de la división sobre la suma.'],
                'tags' => ['procedural', 'cálculo mental'],
            ]);
        }

        return $items;
    }

    private function fractions(SeededRandom $r): array
    {
        $items = [];
        foreach (range(1, 10) as $i) {
            $b = $r->pick([2, 3, 4, 5, 6, 8]);
            $d = $r->pick([2, 3, 4, 5, 6, 8]);
            $a = $r->int(1, $b - 1);
            $c = $r->int(1, $d - 1);
            $num = $a * $d + $c * $b;
            $den = $b * $d;
            $g = $this->gcd($num, $den);
            $value = round($num / $den, 6);
            $items[] = $this->base(sprintf('proc-math-frac-%03d', $i), 'numeric', $b === $d ? 1 : 2, 60, [
                'learning_objective' => 'Sumar fracciones con distinto denominador usando un denominador común.',
                'instructions' => 'Escribe el resultado como fracción simplificada o decimal.',
                'prompt' => "Calcula {$a}/{$b} + {$c}/{$d}.",
                'answer_key' => ['value' => $value, 'tolerance' => 0.001, 'expression' => ($num / $g).'/'.($den / $g)],
                'hints' => ['Busca un denominador común (por ejemplo, el producto de ambos).'],
                'explanation' => "{$a}/{$b} + {$c}/{$d} = ".($a * $d)."/{$den} + ".($c * $b)."/{$den} = {$num}/{$den} = ".($num / $g).'/'.($den / $g).'.',
                'solution_steps' => ["Denominador común: {$b} × {$d} = {$den}.", 'Convierte: '.($a * $d)."/{$den} y ".($c * $b)."/{$den}.", "Suma numeradores: {$num}/{$den}.", 'Simplifica: '.($num / $g).'/'.($den / $g).'.'],
                'common_mistakes' => ['Sumar numeradores y denominadores por separado (a+c)/(b+d).'],
                'tags' => ['procedural', 'fracciones'],
            ]);
        }

        return $items;
    }

    private function percentages(SeededRandom $r): array
    {
        $items = [];
        foreach (range(1, 10) as $i) {
            $pct = $r->pick([5, 10, 12, 15, 20, 25, 30, 40, 60, 75]);
            $base = $r->pick([40, 80, 120, 150, 200, 240, 360, 450, 800, 1200]);
            $value = round($pct * $base / 100, 2);
            $items[] = $this->base(sprintf('proc-math-pct-%03d', $i), 'numeric', in_array($pct, [10, 25, 50], true) ? 1 : 2, 50, [
                'learning_objective' => 'Calcular el porcentaje de una cantidad.',
                'instructions' => 'Calcula sin calculadora.',
                'prompt' => "¿Cuánto es el {$pct} % de {$base}?",
                'answer_key' => ['value' => $value, 'tolerance' => 0.01],
                'hints' => ['Calcula primero el 10 % o el 1 % y escala.'],
                'explanation' => "{$pct} % de {$base} = {$pct}/100 × {$base} = {$value}.",
                'solution_steps' => ['1 % de '.$base.' = '.($base / 100).'.', "Multiplica por {$pct}: {$value}."],
                'common_mistakes' => ['Dividir entre el porcentaje en lugar de multiplicar.', 'Confundir el 15 % con 1/15.'],
                'tags' => ['procedural', 'porcentajes'],
            ]);
        }

        return $items;
    }

    private function truthEvaluation(SeededRandom $r): array
    {
        $forms = [
            ['p ∧ q', fn ($p, $q) => $p && $q, 'Una conjunción es verdadera solo si ambas partes lo son.'],
            ['p ∨ q', fn ($p, $q) => $p || $q, 'Una disyunción es verdadera si al menos una parte lo es.'],
            ['p → q', fn ($p, $q) => ! $p || $q, 'Un condicional solo es falso cuando el antecedente es verdadero y el consecuente falso.'],
            ['¬p ∨ q', fn ($p, $q) => ! $p || $q, 'Primero niega p y después aplica la disyunción.'],
            ['¬(p ∧ q)', fn ($p, $q) => ! ($p && $q), 'Evalúa el paréntesis y después niega (De Morgan: ¬p ∨ ¬q).'],
            ['p ↔ q', fn ($p, $q) => $p === $q, 'Un bicondicional es verdadero cuando ambas partes tienen el mismo valor.'],
        ];
        $items = [];
        foreach (range(1, 12) as $i) {
            [$form, $fn, $rule] = $forms[($i - 1) % count($forms)];
            $p = (bool) $r->int(0, 1);
            $q = (bool) $r->int(0, 1);
            $value = $fn($p, $q);
            $tv = fn ($b) => $b ? 'V' : 'F';
            $items[] = $this->base(sprintf('proc-logic-tt-%03d', $i), 'true_false', $i <= 6 ? 1 : 2, 40, [
                'learning_objective' => 'Evaluar el valor de verdad de una fórmula proposicional.',
                'instructions' => 'Decide si la fórmula es verdadera con los valores indicados.',
                'prompt' => "Si p = {$tv($p)} y q = {$tv($q)}, ¿es verdadera la fórmula {$form}?",
                'answer_key' => ['value' => $value],
                'hints' => ['Sustituye los valores y evalúa de dentro hacia fuera.'],
                'explanation' => $rule." Con p = {$tv($p)} y q = {$tv($q)}, {$form} es ".($value ? 'verdadera' : 'falsa').'.',
                'solution_steps' => ["Sustituye: p = {$tv($p)}, q = {$tv($q)}.", 'Aplica la regla del conector principal.', 'Resultado: '.($value ? 'V' : 'F').'.'],
                'common_mistakes' => ['Pensar que p → q es falso cuando p es falso.'],
                'tags' => ['procedural', 'tablas de verdad'],
            ]);
        }

        return $items;
    }

    private function symbolMatching(SeededRandom $r): array
    {
        $items = [];
        $alphabet = str_split('ABCDEFGHJKLMNPQRSTUVWXYZ23456789');
        foreach (range(1, 12) as $i) {
            $length = 6 + intdiv($i, 3);
            $a = implode('', array_map(fn () => $r->pick($alphabet), range(1, $length)));
            $same = $r->int(0, 1) === 1;
            $b = $a;
            if (! $same) {
                $pos = $r->int(0, $length - 1);
                $replacement = $r->pick(array_values(array_diff($alphabet, [$a[$pos]])));
                $b[$pos] = $replacement;
            }
            $items[] = $this->base(sprintf('proc-ps-sym-%03d', $i), 'true_false', $length < 9 ? 1 : 2, 20, [
                'learning_objective' => 'Comparar con precisión dos cadenas de caracteres.',
                'instructions' => 'Responde rápido pero con cuidado: la precisión importa más que la velocidad.',
                'prompt' => "¿Son idénticas estas dos claves?\n{$a}\n{$b}",
                'answer_key' => ['value' => $same],
                'hints' => ['Compara en bloques de 3 caracteres.'],
                'explanation' => $same ? 'Las dos claves son idénticas carácter a carácter.' : 'Las claves difieren en un carácter; comparar por bloques ayuda a detectarlo.',
                'solution_steps' => ['Divide ambas claves en bloques de 3.', 'Compara bloque a bloque.'],
                'common_mistakes' => ['Confundir caracteres parecidos (8/B, 5/S, 2/Z).'],
                'tags' => ['procedural', 'comparación'],
            ]);
        }

        return $items;
    }

    private function numberPatterns(SeededRandom $r): array
    {
        $items = [];
        foreach (range(1, 10) as $i) {
            $geometric = $i > 5;
            $start = $r->int(2, 9);
            $step = $geometric ? $r->pick([2, 3]) : $r->int(3, 12);
            $seq = [$start];
            for ($k = 1; $k < 6; $k++) {
                $seq[] = $geometric ? $seq[$k - 1] * $step : $seq[$k - 1] + $step;
            }
            $blank = $r->int(3, 5);
            $answer = (string) $seq[$blank];
            $display = array_map('strval', $seq);
            $display[$blank] = null;
            $rule = $geometric ? "multiplicar por {$step}" : "sumar {$step}";
            $items[] = $this->base(sprintf('proc-abs-num-%03d', $i), 'sequence_completion', $geometric ? 2 : 1, 45, [
                'learning_objective' => 'Identificar la regla de una secuencia aritmética o geométrica.',
                'instructions' => 'Completa el hueco de la secuencia.',
                'prompt' => 'Completa la secuencia.',
                'payload' => ['sequence' => $display],
                'answer_key' => ['values' => [$answer]],
                'hints' => ['Observa la diferencia (o el cociente) entre términos consecutivos.'],
                'explanation' => "La regla es {$rule}; por eso el término que falta es {$answer}.",
                'solution_steps' => ['Calcula diferencias entre términos consecutivos.', $geometric ? 'Las diferencias crecen: prueba cocientes.' : 'La diferencia es constante.', "Aplica la regla: {$answer}."],
                'common_mistakes' => ['Asumir una suma constante cuando la secuencia es multiplicativa.'],
                'tags' => ['procedural', 'secuencias'],
            ]);
        }

        return $items;
    }

    private function gcd(int $a, int $b): int
    {
        return $b === 0 ? $a : $this->gcd($b, $a % $b);
    }
}
