<?php

namespace App\Domain\Adaptive;

use App\Domain\Adaptive\Data\MasteryEstimate;

/**
 * Ordered rules R0–R3 (ADAPTIVE_ENGINE.md §4). Never changes difficulty on a single answer.
 *
 * @return array{rule: string, difficulty: int, reasons: list<string>}
 */
class DifficultySelector
{
    public function __construct(private readonly array $config = []) {}

    private function c(string $key): mixed
    {
        return data_get($this->config ?: config('adaptive.v1'), $key);
    }

    public function decide(int $current, MasteryEstimate $e): array
    {
        $a = $this->c('advance');
        $d = $this->c('step_down');

        if ($e->atLevel < (int) $this->c('min_evidence_for_change')) {
            return ['rule' => 'R0_insufficient_evidence', 'difficulty' => $current, 'reasons' => [
                "Solo {$e->atLevel} intentos en el nivel {$current} (mínimo ".$this->c('min_evidence_for_change').').',
            ]];
        }

        $advanceChecks = [
            'mastery' => $e->mastery >= $a['min_mastery'],
            'at_level' => $e->atLevel >= $a['min_at_level'],
            'sessions' => $e->sessionsAtLevel >= $a['min_sessions'],
            'hints' => $e->hintRate <= $a['max_hint_rate'],
            'transfer' => $e->transferCorrect >= $a['min_transfer'],
        ];
        if (! in_array(false, $advanceChecks, true)) {
            $next = min(5, $current + 1);

            return ['rule' => $next === $current ? 'R1_advance_at_max' : 'R1_advance', 'difficulty' => $next, 'reasons' => [
                sprintf('Dominio %.0f %% con %d intentos en %d sesiones, %.0f %% con pistas y %d aciertos en ejercicios nuevos.',
                    $e->mastery * 100, $e->atLevel, $e->sessionsAtLevel, $e->hintRate * 100, $e->transferCorrect),
            ]];
        }

        if ($e->accuracyAtLevelRecent !== null && $e->accuracyAtLevelRecent < $d['max_accuracy'] && $e->sessionsAtLevel >= $d['min_sessions']
            && $e->atLevel >= $d['recent']) {
            $next = max(1, $current - 1);

            return ['rule' => $next === $current ? 'R2_step_down_at_min' : 'R2_step_down', 'difficulty' => $next, 'reasons' => [
                sprintf('Precisión reciente %.0f %% en el nivel %d durante %d sesiones.', $e->accuracyAtLevelRecent * 100, $current, $e->sessionsAtLevel),
            ]];
        }

        $missing = array_keys(array_filter($advanceChecks, fn ($ok) => ! $ok));

        return ['rule' => 'R3_hold', 'difficulty' => $current, 'reasons' => [
            'Se mantiene el nivel; para subir falta: '.implode(', ', $missing).'.',
        ]];
    }
}
