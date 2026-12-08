<?php

namespace App\Domain\Adaptive;

use App\Domain\Content\ErrorCategory;
use App\Domain\Exercise\ExerciseFormat;
use App\Domain\LearningPlan\ProgramBuilder;
use App\Domain\Training\StreakService;
use App\Models\DailySession;
use App\Models\ExerciseAttempt;
use App\Models\LearningProgram;
use App\Models\ReviewSchedule;
use App\Models\SkillEvent;
use App\Models\User;
use App\Models\UserSetting;
use App\Models\UserTopicState;
use Carbon\CarbonImmutable;

/**
 * Read model for dashboards and progress pages (ADAPTIVE_ENGINE.md §9). Only real stored data:
 * when there is no evidence the values are null and the UI shows an empty state.
 */
class LearningProgressService
{
    public function __construct(
        private readonly SkillStateService $states,
        private readonly ProgramBuilder $programs,
        private readonly StreakService $streaks,
    ) {}

    public function skills(User $user): array
    {
        $since7 = now()->subDays(7);
        $since30 = now()->subDays(30);
        $events = SkillEvent::where('user_id', $user->id)->where('created_at', '>=', $since30)->orderBy('id')->get()->groupBy('skill_id');
        $due = ReviewSchedule::where('user_id', $user->id)->where('status', 'pending')
            ->where('due_on', '<=', CarbonImmutable::now($user->timezone())->toDateString())
            ->selectRaw('skill_id, count(*) as c')->groupBy('skill_id')->pluck('c', 'skill_id');

        return $this->states->allStates($user)->sortBy(fn ($s) => [$s->skill->domain->sort ?? 0, $s->skill->id])->map(function ($s) use ($events, $since7, $due) {
            $skillEvents = $events->get($s->skill_id, collect());
            $before7 = $skillEvents->firstWhere(fn ($e) => $e->created_at->gte($since7))?->mastery_before;
            $before30 = $skillEvents->first()?->mastery_before;

            return [
                'code' => $s->skill->code,
                'name' => $s->skill->name,
                'domain' => $s->skill->domain->name,
                'domain_code' => $s->skill->domain->code,
                'mastery' => round((float) $s->mastery * 100, 1),
                'prior' => round((float) $s->prior * 100, 1),
                'prior_source' => $s->prior_source,
                'evidence' => $s->evidence_count,
                'band' => $s->band,
                'difficulty' => $s->recommended_difficulty,
                'accuracy_recent' => $s->accuracy_recent !== null ? round((float) $s->accuracy_recent * 100, 1) : null,
                'hint_rate' => $s->hint_rate !== null ? round((float) $s->hint_rate * 100, 1) : null,
                'trend_7d' => $before7 !== null ? round(((float) $s->mastery - (float) $before7) * 100, 1) : null,
                'trend_30d' => $before30 !== null ? round(((float) $s->mastery - (float) $before30) * 100, 1) : null,
                'last_practiced_at' => $s->last_practiced_at?->toIso8601String(),
                'reviews_due' => (int) ($due[$s->skill_id] ?? 0),
                'state' => $s->state,
                'level' => $s->level,
                'memorization' => (bool) $s->memorization_flag,
                'calibrated' => $s->calibrated_at !== null,
                'targeted_category' => $s->indicators['targeted_category'] ?? null,
                'indicators' => $this->presentIndicators($s->indicators),
                'level_gates' => $s->indicators['level_gates'] ?? null,
                'transfer_profile' => $this->presentTransfer($s->indicators['transfer'] ?? null),
            ];
        })->values()->all();
    }

    /**
     * Indicator vector for the UI: percentages, with null + valid=false meaning "evidencia insuficiente" (never 0).
     *
     * @return array<string, array{value: ?float, valid: bool, n?: int}>|null
     */
    public function presentIndicators(?array $ind): ?array
    {
        if (! $ind || ! isset($ind['i1'])) {
            return null;
        }
        $pct = fn ($v) => $v === null ? null : round((float) $v * 100, 1);

        return [
            'precision' => ['value' => $ind['i1']['valid'] ? $pct($ind['i1']['mean']) : null, 'lower' => $ind['i1']['valid'] ? $pct($ind['i1']['l80']) : null, 'valid' => (bool) $ind['i1']['valid'], 'n' => $ind['i1']['n']],
            'consistency' => ['value' => $pct($ind['i2']['value']), 'valid' => (bool) $ind['i2']['valid'], 'n' => $ind['i2']['sessions']],
            'complexity' => ['value' => $ind['i3']['value'], 'valid' => (bool) $ind['i3']['valid']],
            'fluency' => ['value' => $ind['i4']['value'], 'valid' => (bool) $ind['i4']['valid'], 'n' => $ind['i4']['n']],
            'autonomy' => ['value' => $pct($ind['i5']['value']), 'valid' => (bool) $ind['i5']['valid'], 'n' => $ind['i5']['n']],
            'retention' => ['value' => $pct($ind['i6']['value']), 'valid' => (bool) $ind['i6']['valid'], 'n' => $ind['i6']['n']],
            'transfer' => ['value' => $pct($ind['i7']['value']), 'valid' => (bool) $ind['i7']['valid'], 'n' => $ind['i7']['n']],
        ];
    }

    /**
     * T1–T5 for the UI (GENERAL_COGNITIVE_TRANSFER.md §3), percentages; null value = insufficient evidence.
     */
    public function presentTransfer(?array $t): ?array
    {
        if (! $t || ! isset($t['t1'])) {
            return null;
        }
        $pct = fn ($v) => $v === null ? null : round((float) $v * 100, 1);
        $out = [];
        foreach (['t1', 't2', 't3', 't4', 't5'] as $k) {
            $valid = (bool) ($t[$k]['valid'] ?? false);
            $out[$k] = ['value' => $valid ? $pct($t[$k]['value'] ?? null) : null, 'valid' => $valid, 'n' => (int) ($t[$k]['n'] ?? 0)];
        }

        return $out + [
            'familiarity_gap' => $pct($t['familiarity_gap'] ?? null),
            'transfer_gap' => $pct($t['transfer_gap'] ?? null),
            'main_format' => $t['main_format'] ?? null,
            'main_format_label' => isset($t['main_format']) ? ExerciseFormat::tryFrom($t['main_format'])?->label() : null,
            'formats_transferred' => array_values(array_map(fn ($f) => ExerciseFormat::tryFrom($f)?->label() ?? $f, (array) ($t['formats_transferred'] ?? []))),
        ];
    }

    /**
     * Weekly consistency (decision D8): training days done vs planned this week and in the last 4 weeks.
     * No streaks and no penalties for missed days.
     */
    public function consistency(User $user): array
    {
        $tz = $user->timezone();
        $weekdays = $user->settingsOrDefault()->training_weekdays ?: UserSetting::DEFAULT_WEEKDAYS;
        $now = CarbonImmutable::now($tz);
        $weeks = [];
        for ($w = 3; $w >= 0; $w--) {
            $start = $now->startOfWeek()->subWeeks($w);
            $end = $start->endOfWeek();
            $days = DailySession::where('user_id', $user->id)->where('status', 'completed')
                ->whereBetween('started_at', [$start->utc(), $end->utc()])->has('attempts')->get(['started_at'])
                ->map(fn ($s) => $s->started_at->copy()->setTimezone($tz)->toDateString())->unique()->count();
            $weeks[] = ['week_start' => $start->toDateString(), 'trained' => $days, 'planned' => count($weekdays)];
        }
        $current = end($weeks);

        return ['trained' => $current['trained'], 'planned' => $current['planned'], 'weeks' => $weeks];
    }

    /**
     * Errors by category group and recurring errors (ASSESSMENT_STRATEGY.md §6): the same tag ≥ 3 times in 14 days,
     * in ≥ 2 sessions. A recurring error closes after 3 correct independent answers on new items of its topics.
     */
    public function errorProfile(User $user, int $days = 30): array
    {
        $since = now()->subDays($days);
        $failed = ExerciseAttempt::where('user_id', $user->id)->where('is_correct', false)->where('evaluation_status', 'graded')
            ->where('created_at', '>=', $since)->get(['error_category']);
        $groups = $failed->groupBy(fn ($a) => $a->error_category ? ErrorCategory::from($a->error_category)->group() : 'other')
            ->map(fn ($g, $group) => ['group' => $group, 'label' => ErrorCategory::GROUP_LABELS[$group], 'count' => $g->count()])
            ->sortByDesc('count')->values();

        $recentFailures = ExerciseAttempt::query()->join('exercises', 'exercises.id', '=', 'exercise_attempts.exercise_id')
            ->join('topics', 'topics.id', '=', 'exercises.topic_id')
            ->where('exercise_attempts.user_id', $user->id)->where('exercise_attempts.is_correct', false)
            ->where('exercise_attempts.created_at', '>=', now()->subDays(14))->whereNotNull('exercise_attempts.mistake_tag')
            ->get(['exercise_attempts.uuid', 'exercise_attempts.mistake_tag', 'exercise_attempts.error_category', 'exercise_attempts.daily_session_id',
                'exercise_attempts.created_at', 'exercises.topic_id', 'topics.name as topic_name']);
        $recurring = [];
        foreach ($recentFailures->groupBy('mistake_tag') as $tag => $rows) {
            if ($rows->count() < 3 || $rows->pluck('daily_session_id')->filter()->unique()->count() < 2) {
                continue;
            }
            $last = $rows->max('created_at');
            $topicIds = $rows->pluck('topic_id')->unique();
            $closedBy = ExerciseAttempt::query()->join('exercises', 'exercises.id', '=', 'exercise_attempts.exercise_id')
                ->where('exercise_attempts.user_id', $user->id)->whereIn('exercises.topic_id', $topicIds)
                ->where('exercise_attempts.created_at', '>', $last)->where('exercise_attempts.is_correct', true)
                ->where('exercise_attempts.hints_used', 0)->where('exercise_attempts.answer_revealed', false)->count();
            $category = $rows->last()->error_category;
            $recurring[] = [
                'tag' => $tag,
                'label' => ErrorPatternAnalyzer::LABELS[$tag] ?? str_replace('_', ' ', ucfirst($tag)),
                'category' => $category,
                'category_label' => $category ? ErrorCategory::from($category)->label() : null,
                'count' => $rows->count(),
                'topics' => $rows->pluck('topic_name')->unique()->values()->all(),
                'last_attempt_uuid' => $rows->sortBy('created_at')->last()->uuid,
                'progress_to_close' => min(3, $closedBy),
                'closed' => $closedBy >= 3,
            ];
        }

        return ['groups' => $groups->all(), 'total_failures' => $failed->count(), 'recurring' => collect($recurring)->sortByDesc('count')->values()->all()];
    }

    /** Help index (AI_TUTOR_PERSONALIZATION.md §6): share of this week's items answered with any help. */
    public function helpIndex(User $user, int $days = 7): array
    {
        $attempts = ExerciseAttempt::where('user_id', $user->id)->where('created_at', '>=', now()->subDays($days))->whereNull('assessment_attempt_id')
            ->get(['hints_used', 'answer_revealed']);
        $helped = $attempts->filter(fn ($a) => $a->hints_used > 0 || $a->answer_revealed)->count();
        $index = $attempts->count() ? round($helped / $attempts->count(), 4) : null;

        return ['index' => $index, 'answered' => $attempts->count(), 'helped' => $helped,
            'suggest_no_help' => $index !== null && $attempts->count() >= 10 && $index > (float) config('adaptive.help_index_threshold')];
    }

    /** Level map: every skill with its level and the state of each topic, grouped by level (phase). */
    public function levelMap(User $user): array
    {
        $topicStates = UserTopicState::where('user_id', $user->id)->get()->keyBy('topic_id');
        // Level 4 topics open by their own access rule (D23), not by the skill level.
        $level4 = collect(app(Level4Access::class)->areas($user))->keyBy('topic');

        return $this->states->allStates($user)->load('skill.domain', 'skill.topics')
            ->sortBy(fn ($s) => [$s->skill->domain->sort ?? 0, $s->skill->sort, $s->skill->id])
            ->map(fn ($s) => [
                'code' => $s->skill->code, 'name' => $s->skill->name, 'domain' => $s->skill->domain->name, 'level' => $s->level, 'state' => $s->state,
                'levels' => $s->skill->topics->sortBy([['phase', 'asc'], ['sort', 'asc']])->groupBy('phase')->map(fn ($topics, $phase) => [
                    'level' => (int) $phase,
                    'open' => (int) $phase >= 4 ? $topics->contains(fn ($t) => $level4->get($t->code)['open'] ?? false) : (int) $phase <= $s->level,
                    'topics' => $topics->map(fn ($t) => ['code' => $t->code, 'name' => $t->name, 'state' => $topicStates->get($t->id)?->state ?? 'no_evidence',
                        'mastery' => $topicStates->has($t->id) ? round((float) $topicStates[$t->id]->mastery * 100, 1) : null,
                        'missing' => $level4->get($t->code)['missing'] ?? null])->values()->all(),
                ])->values()->all(),
            ])->values()->all();
    }

    public function program(User $user, ?LearningProgram $program = null): ?array
    {
        $program ??= $user->activeProgram();
        if (! $program || ! $program->currentVersion) {
            return null;
        }
        $now = CarbonImmutable::now($user->timezone());
        $dayNumber = $this->programs->dayNumber($program, $now);
        $days = $program->currentVersion->days()->get();
        $todayStr = $now->toDateString();

        $elapsedTraining = $days->filter(fn ($d) => in_array($d->day_type, ['training', 'assessment'], true)
            && ($d->scheduled_on->toDateString() < $todayStr || $d->status === 'completed'));
        $completed = $elapsedTraining->where('status', 'completed')->count();
        $today = $this->programs->today($program);

        return [
            'uuid' => $program->uuid,
            'name' => $program->name,
            'starts_on' => $program->starts_on->toDateString(),
            'length_days' => $program->length_days,
            'day_number' => max(0, min($dayNumber, $program->length_days)),
            'finished' => $dayNumber > $program->length_days,
            'phase' => ProgramBuilder::phaseForDay(max(1, $dayNumber)),
            'phase_name' => config('cognitive.program.phases.'.ProgramBuilder::phaseForDay(max(1, $dayNumber)).'.name'),
            'version' => $program->currentVersion->version,
            'adherence' => $elapsedTraining->count() ? round($completed / $elapsedTraining->count(), 4) : null,
            'completed_days' => $completed,
            'elapsed_training_days' => $elapsedTraining->count(),
            'missed_days' => $elapsedTraining->where('status', 'planned')->count(),
            'today' => $today ? [
                'id' => $today->id, 'day_number' => $today->day_number, 'day_type' => $today->day_type,
                'status' => $today->status, 'focus' => $today->focus, 'planned_minutes' => $today->planned_minutes,
                'phase' => $today->phase,
            ] : null,
        ];
    }

    public function overview(User $user): array
    {
        $tz = $user->timezone();
        $weekStart = CarbonImmutable::now($tz)->startOfWeek()->utc();
        $weekSessions = DailySession::where('user_id', $user->id)->where('status', 'completed')->where('started_at', '>=', $weekStart);
        $attempts30 = ExerciseAttempt::where('user_id', $user->id)->where('created_at', '>=', now()->subDays(30))->where('evaluation_status', 'graded');
        $total30 = (clone $attempts30)->count();

        return [
            'consistency' => $this->consistency($user),
            'week_minutes' => (int) round((clone $weekSessions)->sum('active_seconds') / 60),
            'week_sessions' => (clone $weekSessions)->count(),
            'attempts_30d' => $total30,
            'accuracy_30d' => $total30 ? round((clone $attempts30)->where('is_correct', true)->count() / $total30, 4) : null,
            'total_attempts' => ExerciseAttempt::where('user_id', $user->id)->count(),
            'reviews_due' => ReviewSchedule::where('user_id', $user->id)->where('status', 'pending')
                ->where('due_on', '<=', CarbonImmutable::now($tz)->toDateString())->count(),
        ];
    }

    /** Daily accuracy and active minutes over the last N days (for charts). */
    public function activitySeries(User $user, int $days = 30): array
    {
        $tz = $user->timezone();
        $from = CarbonImmutable::now($tz)->startOfDay()->subDays($days - 1);
        $attempts = ExerciseAttempt::where('user_id', $user->id)->where('created_at', '>=', $from->utc())
            ->where('evaluation_status', 'graded')->get(['created_at', 'is_correct', 'score']);
        $sessions = DailySession::where('user_id', $user->id)->whereIn('status', ['completed', 'abandoned'])->where('started_at', '>=', $from->utc())
            ->get(['started_at', 'active_seconds']);
        $byDay = $attempts->groupBy(fn ($a) => $a->created_at->copy()->setTimezone($tz)->toDateString());
        $minByDay = $sessions->groupBy(fn ($s) => $s->started_at->copy()->setTimezone($tz)->toDateString());

        $series = [];
        for ($d = $from; $d->lte(CarbonImmutable::now($tz)); $d = $d->addDay()) {
            $key = $d->toDateString();
            $group = $byDay->get($key);
            $series[] = [
                'date' => $key,
                'attempts' => $group?->count() ?? 0,
                'accuracy' => $group && $group->count() ? round($group->where('is_correct', true)->count() / $group->count(), 4) : null,
                'minutes' => round(($minByDay->get($key)?->sum('active_seconds') ?? 0) / 60, 1),
            ];
        }

        return $series;
    }

    /** Mastery history per skill (from skill_events), for line charts. */
    public function masteryHistory(User $user, ?int $skillId = null, int $days = 90): array
    {
        return SkillEvent::where('user_id', $user->id)->where('created_at', '>=', now()->subDays($days))
            ->when($skillId, fn ($q) => $q->where('skill_id', $skillId))
            ->with('skill:id,code,name')->orderBy('id')->get()
            ->groupBy('skill_id')->map(fn ($events) => [
                'skill' => $events->first()->skill->name,
                'code' => $events->first()->skill->code,
                'points' => $events->groupBy(fn ($e) => $e->created_at->copy()->setTimezone($user->timezone())->toDateString())
                    ->map(fn ($g, $date) => ['date' => $date, 'mastery' => round((float) $g->last()->mastery_after * 100, 1)])->values()->all(),
            ])->values()->all();
    }
}
