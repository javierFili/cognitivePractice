<?php

namespace App\Domain\Adaptive;

use App\Models\DailySession;
use App\Models\ReviewSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Topic-level spaced repetition (simplified SM-2, ADAPTIVE_ENGINE.md §7). Reviewing a topic means
 * solving a DIFFERENT exercise of that topic, so it measures transfer rather than answer recall.
 */
class ReviewScheduler
{
    /** Pure scheduling step. @return array{interval: int, ease: float, repetitions: int} */
    public function next(int $interval, float $ease, int $repetitions, float $quality): array
    {
        $cfg = config('adaptive.review');
        if ($quality < $cfg['pass_quality']) {
            return ['interval' => 1, 'ease' => round(max($cfg['min_ease'], $ease - 0.2), 2), 'repetitions' => 0];
        }

        $repetitions++;
        $interval = match ($repetitions) {
            1 => 1,
            2 => 3,
            default => max(1, (int) round($interval * $ease)),
        };
        $ease = round(min($cfg['max_ease'], max($cfg['min_ease'], $ease + 0.1 * ($quality - 0.8))), 2);

        return ['interval' => min($interval, 120), 'ease' => $ease, 'repetitions' => $repetitions];
    }

    public function scheduleAfterSession(DailySession $session): void
    {
        $today = CarbonImmutable::now($session->user->timezone())->startOfDay();

        $byTopic = $session->attempts()
            ->join('exercises', 'exercises.id', '=', 'exercise_attempts.exercise_id')
            ->where('exercise_attempts.evaluation_status', 'graded')
            ->groupBy('exercises.topic_id', 'exercises.skill_id')
            ->where('exercises.status', '!=', 'practice')
            // ADAPTIVE_ENGINE_SPEC.md §6: an answer with help counts at most as quality 0.6.
            ->selectRaw('exercises.topic_id, exercises.skill_id, AVG(CASE WHEN exercise_attempts.hints_used > 0 OR exercise_attempts.answer_revealed = 1 OR exercise_attempts.item_mode = ? THEN LEAST(exercise_attempts.score, ?) ELSE exercise_attempts.score END) as quality', ['guided', (float) config('adaptive.review.hinted_quality_cap')])
            ->get();

        DB::transaction(function () use ($byTopic, $session, $today) {
            foreach ($byTopic as $row) {
                $schedule = ReviewSchedule::firstOrNew(['user_id' => $session->user_id, 'topic_id' => $row->topic_id], [
                    'skill_id' => $row->skill_id, 'interval_days' => 0, 'ease' => config('adaptive.review.initial_ease'), 'repetitions' => 0,
                ]);
                $wasDue = $schedule->exists && $schedule->status === 'pending' && $schedule->due_on?->lte($today);
                $next = $this->next((int) $schedule->interval_days, (float) $schedule->ease, (int) $schedule->repetitions, (float) $row->quality);

                $schedule->fill([
                    'skill_id' => $row->skill_id,
                    'interval_days' => $next['interval'],
                    'ease' => $next['ease'],
                    'repetitions' => $next['repetitions'],
                    'last_quality' => round((float) $row->quality, 4),
                    'due_on' => $today->addDays($next['interval'])->toDateString(),
                    'status' => 'pending',
                    'last_reviewed_at' => now(),
                    'completed_reviews' => (int) $schedule->completed_reviews + ($wasDue ? 1 : 0),
                ])->save();
            }
        });
    }
}
