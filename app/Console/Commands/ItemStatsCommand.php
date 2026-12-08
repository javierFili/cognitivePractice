<?php

namespace App\Console\Commands;

use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\ExerciseItemStat;
use Illuminate\Console\Command;

/**
 * Empirical item statistics (LEVEL_4_COGNITIVE_INTEGRATION.md §5.1, quality): attempts, empirical p (all and first
 * attempts), median time and time ratio, plus review flags. Read-only for the engine: they only guide the review.
 */
class ItemStatsCommand extends Command
{
    protected $signature = 'content:item-stats {--min=5 : Minimum attempts before flagging}';

    protected $description = 'Calcula las estadísticas empíricas por ejercicio (exercise_item_stats)';

    public function handle(): int
    {
        $min = (int) $this->option('min');
        $updated = 0;
        $flagged = 0;
        Exercise::query()->whereHas('attempts', fn ($q) => $q->where('evaluation_status', 'graded'))
            ->select(['id', 'estimated_seconds'])->chunkById(200, function ($exercises) use ($min, &$updated, &$flagged) {
                foreach ($exercises as $exercise) {
                    $attempts = ExerciseAttempt::where('exercise_id', $exercise->id)->where('evaluation_status', 'graded')
                        ->orderBy('submitted_at')->orderBy('id')->get(['user_id', 'score', 'response_ms']);
                    $first = $attempts->unique('user_id');
                    $times = $attempts->pluck('response_ms')->filter()->sort()->values();
                    $median = $times->isEmpty() ? null : (int) $times[intdiv($times->count(), 2)];
                    $pFirst = $first->isEmpty() ? null : round($first->filter(fn ($a) => $a->score >= 0.8)->count() / $first->count(), 4);
                    $ratio = $median && $exercise->estimated_seconds ? round($median / 1000 / $exercise->estimated_seconds, 3) : null;
                    $flags = [];
                    if ($first->count() >= $min && $pFirst !== null && $pFirst >= 0.95) {
                        $flags[] = 'too_easy';
                    }
                    if ($first->count() >= $min && $pFirst !== null && $pFirst <= 0.15) {
                        $flags[] = 'too_hard_or_ambiguous';
                    }
                    if ($attempts->count() >= $min && $ratio !== null && $ratio >= 2.0) {
                        $flags[] = 'slow';
                    }
                    if ($attempts->count() >= $min && $ratio !== null && $ratio <= 0.25) {
                        $flags[] = 'very_fast';
                    }
                    ExerciseItemStat::updateOrCreate(['exercise_id' => $exercise->id], [
                        'attempts' => $attempts->count(), 'first_attempts' => $first->count(),
                        'p_correct' => round($attempts->filter(fn ($a) => $a->score >= 0.8)->count() / max(1, $attempts->count()), 4),
                        'p_first' => $pFirst, 'median_ms' => $median, 'time_ratio' => $ratio, 'flags' => $flags, 'computed_at' => now(),
                    ]);
                    $updated++;
                    $flagged += $flags ? 1 : 0;
                }
            });
        $this->info("Estadísticas actualizadas: {$updated} ejercicios · con banderas: {$flagged}.");

        return self::SUCCESS;
    }
}
