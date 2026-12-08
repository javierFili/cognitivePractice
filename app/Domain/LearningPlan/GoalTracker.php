<?php

namespace App\Domain\LearningPlan;

use App\Models\DailySession;
use App\Models\LearningGoal;
use App\Models\User;
use Carbon\CarbonImmutable;

/** Recomputes goal progress from stored facts (sessions, skill states); never trusts client values. */
class GoalTracker
{
    public function refresh(User $user): void
    {
        $program = $user->activeProgram();
        if (! $program) {
            return;
        }
        $tz = $user->timezone();
        $start = CarbonImmutable::parse($program->starts_on->toDateString(), $tz)->startOfDay();
        $today = CarbonImmutable::now($tz)->startOfDay();

        foreach ($program->goals()->get() as $goal) {
            $value = match ($goal->metric) {
                'sessions', 'minutes' => $this->weekValue($user, $goal, $start),
                'mastery' => round((float) ($user->skillStates()->where('skill_id', $goal->skill_id)->value('mastery') ?? 0) * 100, 2),
                default => $goal->current_value,
            };
            $status = match (true) {
                $value >= $goal->target_value => 'achieved',
                $goal->due_on && $goal->due_on->lt($today) => 'missed',
                default => 'active',
            };
            $goal->update(['current_value' => $value, 'status' => $status]);
        }
    }

    private function weekValue(User $user, LearningGoal $goal, CarbonImmutable $start): float
    {
        $from = $start->addDays(($goal->week_number - 1) * 7)->utc();
        $to = $start->addDays($goal->week_number * 7)->utc();
        $sessions = DailySession::where('user_id', $user->id)->where('status', DailySession::STATUS_COMPLETED)
            ->whereBetween('started_at', [$from, $to])->whereHas('attempts');

        if ($goal->metric === 'minutes') {
            return round($sessions->sum('active_seconds') / 60, 2);
        }

        // Distinct local days with at least one completed session.
        return (float) $sessions->get(['started_at'])
            ->map(fn ($s) => $s->started_at->copy()->setTimezone($user->timezone())->toDateString())
            ->unique()->count();
    }
}
