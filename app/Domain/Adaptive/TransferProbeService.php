<?php

namespace App\Domain\Adaptive;

use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\TransferProbe;
use App\Models\User;
use App\Models\UserSkillState;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Transfer probes (GENERAL_COGNITIVE_TRANSFER.md §4): once a format accumulates enough good independent practice in a
 * skill, an exercise of ANOTHER format of the same skill is scheduled 2–5 days later. Probes are ordinary bank
 * exercises (the learner does not see a difference); at most one per session, in M3, never in 5-minute sessions.
 */
class TransferProbeService
{
    public function afterAttempt(ExerciseAttempt $attempt): void
    {
        $exercise = $attempt->exercise()->withTrashed()->first(['id', 'skill_id', 'topic_id', 'format', 'status']);
        if (! $exercise || ! $exercise->format || $exercise->status === 'practice' || $attempt->evaluation_status !== 'graded') {
            return;
        }
        $user = $attempt->user;
        if ($attempt->item_mode === 'probe') {
            TransferProbe::where('user_id', $user->id)->where('skill_id', $exercise->skill_id)->where('target_format', $exercise->format)
                ->where('status', 'pending')->orderBy('due_on')->limit(1)
                ->update(['status' => 'done', 'exercise_attempt_id' => $attempt->id, 'updated_at' => now()]);
        }

        $state = UserSkillState::where('user_id', $user->id)->where('skill_id', $exercise->skill_id)->first();
        $format = $state?->indicators['transfer']['by_format'][$exercise->format] ?? null;
        $cfg = config('adaptive.probes');
        if (! $state || ! $format || $format['independent'] < $cfg['min_independent'] || ($format['accuracy'] ?? 0) < $cfg['min_accuracy']) {
            return;
        }
        if (TransferProbe::where('user_id', $user->id)->where('skill_id', $exercise->skill_id)->where('source_format', $exercise->format)->exists()) {
            return;
        }
        $target = $this->targetFormat($state, $exercise->format);
        if (! $target) {
            return;
        }
        [$min, $max] = $cfg['due_days'];
        $offset = $min + crc32($user->id.':'.$exercise->skill_id.':'.$exercise->format) % ($max - $min + 1);
        TransferProbe::create([
            'user_id' => $user->id, 'skill_id' => $exercise->skill_id, 'source_format' => $exercise->format, 'target_format' => $target,
            'due_on' => CarbonImmutable::now($user->timezone())->addDays($offset)->toDateString(), 'status' => 'pending',
        ]);
    }

    /** Least practised format of the skill's open topics, other than the source and not yet well practised. */
    public function targetFormat(UserSkillState $state, string $source): ?string
    {
        $byFormat = $state->indicators['transfer']['by_format'] ?? [];
        $min = (int) config('adaptive.probes.min_independent');

        return Exercise::published()->whereIn('topic_id', SkillStateService::availableTopicIds($state))
            ->whereNotNull('format')->where('format', '!=', $source)->distinct()->orderBy('format')->pluck('format')
            ->reject(fn ($f) => ($byFormat[$f]['independent'] ?? 0) >= $min)
            ->sortBy(fn ($f) => [$byFormat[$f]['n'] ?? 0, $f])->first();
    }

    /** Pending probes due today or earlier (old ones expire). */
    public function due(User $user): Collection
    {
        $today = CarbonImmutable::now($user->timezone());
        TransferProbe::where('user_id', $user->id)->where('status', 'pending')
            ->where('due_on', '<', $today->subDays((int) config('adaptive.probes.expire_days'))->toDateString())
            ->update(['status' => 'expired', 'updated_at' => now()]);

        return TransferProbe::where('user_id', $user->id)->where('status', 'pending')->where('due_on', '<=', $today->toDateString())
            ->orderBy('due_on')->orderBy('id')->get();
    }
}
