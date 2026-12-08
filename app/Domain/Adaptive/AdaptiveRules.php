<?php

namespace App\Domain\Adaptive;

/**
 * adaptive-v2.1 rules A0–A8, evaluated in order (ADAPTIVE_ENGINE_SPEC.md §2; A8 vary_format goes before A5). Pure. Never changes anything on
 * a single answer: every rule needs evidence spread over sessions.
 *
 * @return array{rule: string, difficulty: int, level: int, reasons: list<string>, targeted_category: ?string}
 */
class AdaptiveRules
{
    public function __construct(private readonly array $config = []) {}

    private function c(string $key): mixed
    {
        return data_get($this->config ?: config('adaptive'), $key);
    }

    /**
     * @param  array<string, mixed>  $ind  skill indicators (MasteryIndicatorCalculator::calculate)
     * @param  array<string, mixed>|null  $levelInd  indicators restricted to the topics of the current level
     */
    public function decide(int $difficulty, int $level, array $ind, string $previousState, ?array $levelInd = null): array
    {
        $out = fn (string $rule, int $d, int $l, array $reasons, ?string $category = null) => [
            'rule' => $rule, 'difficulty' => $d, 'level' => $l, 'reasons' => $reasons, 'targeted_category' => $category,
        ];
        $at = $ind['at_level'];
        $state = $ind['state'];

        if (! $ind['i1']['valid']) {
            return $out('A0_insufficient_evidence', $difficulty, $level, [
                sprintf('Solo %d intentos en esta habilidad (mínimo %d): se mantiene el punto de partida.', $ind['i1']['n'], $this->c('min.i1')),
            ]);
        }

        if ($state === 'recover' && $previousState !== 'recover') {
            return $out('A1_recover', max(1, $difficulty - 1), $level, [
                'Los dos últimos repasos de retención quedaron por debajo del 50 %: lección breve de repaso y un nivel de dificultad menos.',
            ]);
        }

        $d = $this->c('step_down');
        if ($at['recent_n'] >= $d['recent'] && $at['recent_accuracy'] !== null && $at['recent_accuracy'] < $d['max_accuracy']
            && $at['recent_sessions'] >= $d['min_sessions']) {
            $next = max(1, $difficulty - 1);

            return $out($next === $difficulty ? 'A2_step_down_at_min' : 'A2_step_down', $next, $level, [
                sprintf('Precisión de %.0f %% en los últimos %d intentos del nivel %d, en %d sesiones: más ejemplos guiados.',
                    $at['recent_accuracy'] * 100, $at['recent_n'], $difficulty, $at['recent_sessions']),
            ]);
        }

        if ($category = $ind['errors']['dominant']) {
            return $out('A3_targeted_error', $difficulty, $level, [
                sprintf('El %d %% de tus fallos recientes son de tipo «%s»: se añaden ejercicios dirigidos.',
                    round($ind['errors']['counts'][$category] / max(1, $ind['errors']['failures']) * 100), $category),
            ], $category);
        }

        if ($ind['memorization']['flag']) {
            return $out('A4_memorization_check', $difficulty, $level, [
                'Aciertas más los ejercicios repetidos que sus variantes nuevas: se priorizan variantes de otras familias y no se avanza por ahora.',
            ]);
        }

        // A8 (v2.1): the skill works in the practised format but not in others → vary the format, don't go harder.
        $gap = $ind['transfer']['transfer_gap'] ?? null;
        if ($gap !== null && $gap >= (float) $this->c('transfer.vary_format_gap')) {
            return $out('A8_vary_format', $difficulty, $level, [
                sprintf('Aciertas el %.0f %% de los ítems nuevos en el formato practicado y el %.0f %% en otros formatos: se practican otros formatos antes de subir la dificultad.',
                    $ind['transfer']['t2']['value'] * 100, $ind['transfer']['t5']['value'] * 100),
            ]);
        }

        $a = $this->c('advance_difficulty');
        $checks = [
            'precisión L80' => $at['l80'] !== null && $at['l80'] >= $a['l80'],
            'intentos independientes' => $at['independent'] >= $a['independent'],
            'consistencia' => $ind['i2']['valid'] && $ind['i2']['value'] >= $a['consistency'],
            'autonomía' => $ind['i5']['valid'] && $ind['i5']['value'] >= $a['autonomy'],
            'variantes nuevas' => $at['new_variant_correct'] >= $a['new_variant_correct'],
            'sesiones en el nivel' => $at['sessions'] >= $a['min_sessions'],
        ];
        if (! in_array(false, $checks, true) && $difficulty < 5) {
            return $out('A5_advance_difficulty', $difficulty + 1, $level, [
                sprintf('L80 de %.0f %% con %d intentos independientes en %d sesiones y %d aciertos en variantes nuevas.',
                    $at['l80'] * 100, $at['independent'], $at['sessions'], $at['new_variant_correct']),
            ]);
        }

        $gates = ($levelInd ?? $ind)['gates'];
        if ($gates['passed'] && $level < (int) $this->c('max_level')) {
            return $out('A6_advance_level', $difficulty, $level + 1, [
                'Puertas de nivel superadas (precisión, sesiones, consistencia, autonomía, retención, transferencia y otros formatos): se abren los temas del nivel '.($level + 1).'.',
            ]);
        }

        $missing = array_keys(array_filter($checks, fn ($ok) => ! $ok));

        return $out('A7_hold', $difficulty, $level, [
            $missing ? 'Se mantiene la dificultad; para subir falta: '.implode(', ', $missing).'.' : 'Se mantiene la dificultad.',
        ]);
    }
}
