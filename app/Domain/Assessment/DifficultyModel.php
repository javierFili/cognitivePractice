<?php

namespace App\Domain\Assessment;

use App\Models\ExerciseAttempt;
use Illuminate\Support\Facades\DB;

/**
 * Simple logistic (Rasch-like) model for difficulty-adjusted comparisons between parallel forms
 * (ASSESSMENT_STRATEGY.md §4): p = σ(θ − b).
 * - b per family (or per exercise without family): nominal difficulty as a weak prior, updated with every graded
 *   attempt in the bank.
 * - θ per section: maximum a posteriori with a N(0, 1) prior (so 0/n or n/n stay finite), with its standard error.
 * Orientative by design: with few attempts per family the equivalence of the forms cannot be verified, and the
 * report says so.
 */
class DifficultyModel
{
    public const PRIOR_ATTEMPTS = 2.0;

    public const MIN_ATTEMPTS_FOR_CALIBRATED = 5;

    /** @param list<int> $exerciseIds @return array<int, array{b: float, attempts: int}> */
    public function difficulties(array $exerciseIds): array
    {
        if ($exerciseIds === []) {
            return [];
        }
        $exercises = DB::table('exercises')->whereIn('id', $exerciseIds)->get(['id', 'difficulty', 'family_code']);
        $families = $exercises->pluck('family_code')->filter()->unique()->values();
        $stats = ExerciseAttempt::query()->join('exercises', 'exercises.id', '=', 'exercise_attempts.exercise_id')
            ->where('exercise_attempts.evaluation_status', 'graded')
            ->where(fn ($q) => $q->whereIn('exercises.family_code', $families)->orWhereIn('exercises.id', $exerciseIds))
            ->selectRaw('COALESCE(exercises.family_code, CONCAT("ex-", exercises.id)) as k, COUNT(*) as n, SUM(exercise_attempts.score) as s')
            ->groupBy('k')->get()->keyBy('k');

        $out = [];
        foreach ($exercises as $e) {
            $key = $e->family_code ?: 'ex-'.$e->id;
            $n = (int) ($stats[$key]->n ?? 0);
            $s = (float) ($stats[$key]->s ?? 0);
            $nominal = ((int) $e->difficulty - 3) * 0.8;
            $pNominal = self::sigmoid(-$nominal);
            // Smoothed proportion correct → difficulty b = −logit(p).
            $p = ($s + self::PRIOR_ATTEMPTS * $pNominal) / ($n + self::PRIOR_ATTEMPTS);
            $p = min(0.97, max(0.03, $p));
            $out[$e->id] = ['b' => round(-log($p / (1 - $p)), 4), 'attempts' => $n];
        }

        return $out;
    }

    /**
     * @param  list<array{score: float, b: float}>  $responses
     * @return array{theta: float, se: float, n: int}
     */
    public function theta(array $responses): array
    {
        $theta = 0.0;
        for ($i = 0; $i < 50; $i++) {
            $gradient = -$theta; // N(0,1) prior
            $information = 1.0;
            foreach ($responses as $r) {
                $p = self::sigmoid($theta - $r['b']);
                $gradient += $r['score'] - $p;
                $information += $p * (1 - $p);
            }
            $step = $gradient / $information;
            $theta += $step;
            if (abs($step) < 1e-6) {
                break;
            }
        }
        $information = 1.0;
        foreach ($responses as $r) {
            $p = self::sigmoid($theta - $r['b']);
            $information += $p * (1 - $p);
        }

        return ['theta' => round($theta, 3), 'se' => round(1 / sqrt($information), 3), 'n' => count($responses)];
    }

    public static function sigmoid(float $x): float
    {
        return 1 / (1 + exp(-$x));
    }
}
