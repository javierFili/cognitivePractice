<?php

namespace App\Domain\Reporting;

use App\Domain\AI\AICoachService;
use App\Domain\AI\Exceptions\AIException;
use App\Domain\Training\StreakService;
use App\Models\DailySession;
use App\Models\ExerciseAttempt;
use App\Models\ProgressReport;
use App\Models\ReviewSchedule;
use App\Models\SkillEvent;
use App\Models\User;
use App\Models\UserSkillState;
use Carbon\CarbonImmutable;

/**
 * Weekly progress reports computed only from the learner's real records (attempts, sessions, skill events).
 * A week without any activity produces no report. The optional AI narrative only rephrases these numbers.
 */
class ProgressReportService
{
    public function __construct(
        private readonly StreakService $streaks,
        private readonly AICoachService $coach,
    ) {}

    /** Monday (local time) of the last fully finished week for this user. */
    public function lastCompletedWeek(User $user): CarbonImmutable
    {
        return CarbonImmutable::now($user->timezone())->startOfWeek()->subWeek()->startOfDay();
    }

    /**
     * Builds (or rebuilds) the weekly report starting at $weekStart (a local Monday). Returns null when the
     * week has no activity at all.
     */
    public function generateWeekly(User $user, CarbonImmutable $weekStart, bool $withNarrative = true): ?ProgressReport
    {
        $tz = $user->timezone();
        $start = CarbonImmutable::parse($weekStart->toDateString(), $tz)->startOfWeek();
        $end = $start->endOfWeek();

        $data = $this->metrics($user, $start, $end);
        if ($data['attempts'] === 0 && $data['sessions_completed'] === 0) {
            return null;
        }

        $report = ProgressReport::updateOrCreate(
            ['user_id' => $user->id, 'period_type' => 'week', 'period_start' => $start->toDateString()],
            ['period_end' => $end->toDateString(), 'data' => $data],
        );

        if ($withNarrative && $this->narrativeAvailable($user)) {
            $this->attachNarrative($user, $report);
        }

        return $report->fresh();
    }

    public function narrativeAvailable(User $user): bool
    {
        $status = $this->coach->status($user);

        return $status['configured'] && $status['enabled_for_user'];
    }

    /** Asks the AI to phrase the computed metrics. Failures leave the report without narrative. */
    public function attachNarrative(User $user, ProgressReport $report): void
    {
        try {
            $interaction = $this->coach->weeklyNarrative($user, $this->narrativeMetrics($report->data));
            if ($interaction->status === 'ok' && $interaction->response_text) {
                $report->update(['narrative' => $interaction->response_text, 'ai_interaction_id' => $interaction->id]);
            }
        } catch (AIException) {
            // Limit reached or provider unavailable: the numeric report stands on its own.
        }
    }

    /** @return array<string, mixed> */
    public function metrics(User $user, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $current = $this->periodStats($user, $start, $end);
        $previous = $this->periodStats($user, $start->subWeek(), $end->subWeek());

        $events = SkillEvent::with('skill.domain')->where('user_id', $user->id)
            ->whereBetween('created_at', [$start->utc(), $end->utc()])->orderBy('id')->get();
        $skillChanges = $events->groupBy('skill_id')->map(function ($group) {
            $first = $group->first();
            $before = (float) $first->mastery_before;
            $after = (float) $group->last()->mastery_after;

            return [
                'skill' => $first->skill->name,
                'domain' => $first->skill->domain?->name,
                'before' => round($before, 4),
                'after' => round($after, 4),
                'delta' => round($after - $before, 4),
                'events' => $group->count(),
            ];
        })->sortByDesc('delta')->values();

        $weakest = UserSkillState::with('skill')->where('user_id', $user->id)->where('evidence_count', '>', 0)
            ->orderBy('mastery')->limit(3)->get()
            ->map(fn ($s) => ['skill' => $s->skill->name, 'mastery' => round((float) $s->mastery, 4)])->values();

        $recommendations = [];
        foreach ($weakest as $w) {
            $recommendations[] = "Refuerza «{$w['skill']}» (dominio actual ".(int) round($w['mastery'] * 100).' %).';
        }
        $due = ReviewSchedule::where('user_id', $user->id)->where('status', 'pending')
            ->where('due_on', '<=', CarbonImmutable::now($user->timezone())->toDateString())->count();
        if ($due > 0) {
            $recommendations[] = "Tienes {$due} repaso(s) pendiente(s): empieza por ellos en tu próxima sesión.";
        }
        if ($current['sessions_completed'] < 3) {
            $recommendations[] = 'Intenta completar al menos 3 sesiones la próxima semana para consolidar lo aprendido.';
        }

        return [
            ...$current,
            'period' => ['start' => $start->toDateString(), 'end' => $end->toDateString(), 'timezone' => $user->timezone()],
            'previous' => [
                'attempts' => $previous['attempts'],
                'accuracy' => $previous['accuracy'],
                'active_minutes' => $previous['active_minutes'],
                'sessions_completed' => $previous['sessions_completed'],
            ],
            'skill_changes' => $skillChanges->all(),
            'top_gains' => $skillChanges->where('delta', '>', 0)->take(3)->values()->all(),
            'top_drops' => $skillChanges->where('delta', '<', 0)->sortBy('delta')->take(3)->values()->all(),
            'weakest_skills' => $weakest->all(),
            'streak' => $this->streaks->current($user),
            'reviews_due' => $due,
            'recommendations' => $recommendations,
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function periodStats(User $user, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $attempts = ExerciseAttempt::with('exercise.topic.skill.domain')->where('user_id', $user->id)
            ->whereBetween('submitted_at', [$start->utc(), $end->utc()])->get();
        $graded = $attempts->where('evaluation_status', 'graded');
        $sessions = DailySession::where('user_id', $user->id)->whereBetween('started_at', [$start->utc(), $end->utc()])->get();

        $byDomain = $graded->groupBy(fn ($a) => $a->exercise?->topic?->skill?->domain?->name ?? '—')
            ->map(fn ($g, $name) => [
                'domain' => $name,
                'attempts' => $g->count(),
                'accuracy' => round($g->where('is_correct', true)->count() / $g->count(), 4),
            ])->sortByDesc('attempts')->values();

        $mistakes = $attempts->whereNotNull('mistake_tag')->countBy('mistake_tag')->sortDesc()->take(5);

        return [
            'attempts' => $attempts->count(),
            'graded' => $graded->count(),
            'correct' => $graded->where('is_correct', true)->count(),
            'accuracy' => $graded->count() ? round($graded->where('is_correct', true)->count() / $graded->count(), 4) : null,
            'avg_score' => $graded->count() ? round((float) $graded->avg('score'), 4) : null,
            'hints_used' => (int) $attempts->sum('hints_used'),
            'offline_attempts' => $attempts->where('source', 'offline')->count(),
            'sessions_completed' => $sessions->where('status', 'completed')->count(),
            'sessions_abandoned' => $sessions->where('status', 'abandoned')->count(),
            'active_minutes' => (int) round($sessions->sum('active_seconds') / 60),
            'active_days' => $attempts->map(fn ($a) => $a->submitted_at->copy()->setTimezone($user->timezone())->toDateString())->unique()->count(),
            'by_domain' => $byDomain->all(),
            'mistakes' => $mistakes->all(),
        ];
    }

    /** Only aggregate numbers go to the AI provider: no names, emails or exercise content. */
    private function narrativeMetrics(array $data): array
    {
        return [
            'intentos' => $data['attempts'],
            'precision' => $data['accuracy'],
            'minutos_activos' => $data['active_minutes'],
            'sesiones_completadas' => $data['sessions_completed'],
            'dias_activos' => $data['active_days'],
            'racha' => $data['streak'],
            'semana_anterior' => $data['previous'],
            'por_area' => $data['by_domain'],
            'mayores_avances' => $data['top_gains'],
            'mayores_retrocesos' => $data['top_drops'],
            'errores_frecuentes' => $data['mistakes'],
        ];
    }
}
