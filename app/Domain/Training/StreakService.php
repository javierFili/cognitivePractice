<?php

namespace App\Domain\Training;

use App\Models\User;
use App\Models\UserSetting;
use Carbon\CarbonImmutable;

/**
 * Consecutive training days. Planned rest days (weekdays the user does not train) do not break the streak.
 */
class StreakService
{
    public function registerActivity(User $user, ?CarbonImmutable $on = null): void
    {
        $on = ($on ?? CarbonImmutable::now($user->timezone()))->startOfDay();
        $streak = $user->streak()->firstOrCreate([]);
        $last = $streak->last_active_on ? CarbonImmutable::parse($streak->last_active_on->toDateString())->startOfDay() : null;

        if ($last && $last->gte($on)) {
            return;
        }

        $weekdays = $user->settings?->training_weekdays ?: UserSetting::DEFAULT_WEEKDAYS;
        $continues = false;
        if ($last) {
            $continues = true;
            for ($d = $last->addDay(); $d->lt($on); $d = $d->addDay()) {
                if (in_array($d->dayOfWeekIso, $weekdays, true)) {
                    $continues = false;
                    break;
                }
            }
        }

        $current = $continues ? $streak->current_days + 1 : 1;
        $streak->update([
            'current_days' => $current,
            'longest_days' => max($streak->longest_days, $current),
            'last_active_on' => $on->toDateString(),
        ]);
    }

    /** Current streak as of today (0 if a training day was missed since the last activity). */
    public function current(User $user): int
    {
        $streak = $user->streak;
        if (! $streak?->last_active_on) {
            return 0;
        }
        $today = CarbonImmutable::now($user->timezone())->startOfDay();
        $last = CarbonImmutable::parse($streak->last_active_on->toDateString(), $user->timezone())->startOfDay();
        $weekdays = $user->settings?->training_weekdays ?: UserSetting::DEFAULT_WEEKDAYS;
        for ($d = $last->addDay(); $d->lt($today); $d = $d->addDay()) {
            if (in_array($d->dayOfWeekIso, $weekdays, true)) {
                return 0;
            }
        }

        return $streak->current_days;
    }
}
