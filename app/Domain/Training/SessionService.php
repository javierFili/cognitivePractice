<?php

namespace App\Domain\Training;

use App\Domain\Adaptive\ExerciseRecommendationService;
use App\Domain\Adaptive\ReviewScheduler;
use App\Domain\Adaptive\SkillStateService;
use App\Domain\Content\ErrorCategory;
use App\Domain\Exercise\AttemptRecorder;
use App\Domain\Exercise\Data\RecordAttemptData;
use App\Domain\Exercise\ExercisePresenter;
use App\Domain\LearningPlan\GoalTracker;
use App\Domain\LearningPlan\ProgramBuilder;
use App\Models\AttemptEvent;
use App\Models\DailySession;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\LessonView;
use App\Models\SessionItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Lifecycle of a training session: start → (show / hint / reveal / answer / skip)* → pause/resume → complete|abandon.
 * All timing is measured on the server; client timings are only stored as secondary signals.
 */
class SessionService
{
    public const KINDS = ['daily', 'short', 'review', 'free'];

    public function __construct(
        private readonly SessionComposer $composer,
        private readonly ExerciseRecommendationService $recommender,
        private readonly AttemptRecorder $recorder,
        private readonly ExercisePresenter $presenter,
        private readonly ReviewScheduler $reviews,
        private readonly StreakService $streaks,
        private readonly ProgramBuilder $programs,
        private readonly GoalTracker $goals,
        private readonly SkillStateService $states,
    ) {}

    public function openSession(User $user): ?DailySession
    {
        return $user->dailySessions()->where('status', DailySession::STATUS_IN_PROGRESS)->latest('id')->first();
    }

    public function start(User $user, int $minutes, string $kind = 'daily'): DailySession
    {
        if (! in_array($minutes, config('cognitive.session_lengths'), true)) {
            throw new \DomainException('Duración de sesión no válida.');
        }
        if ($open = $this->openSession($user)) {
            return $open;
        }

        $now = CarbonImmutable::now($user->timezone());
        $program = $user->activeProgram();
        $day = $program ? $this->programs->today($program) : null;
        $calendarPhase = $day?->phase ?? ($program ? ProgramBuilder::phaseForDay($this->programs->dayNumber($program, $now)) : 1);
        $blocks = $this->composer->blocks($minutes, $now->dayOfWeekIso, $user);
        $uuid = (string) Str::uuid();
        $calibrating = $this->calibrating($user);
        $queue = $this->recommender->buildQueue($user, array_values(array_filter($blocks, fn ($b) => $b['block'] !== 'reflection')), $uuid, $calibrating);

        if ($queue === []) {
            throw new \DomainException('No hay ejercicios publicados disponibles. Importa el contenido con «php artisan content:import».');
        }

        return DB::transaction(function () use ($user, $minutes, $kind, $day, $blocks, $uuid, $queue, $calendarPhase, $calibrating) {
            $session = DailySession::create([
                'uuid' => $uuid,
                'user_id' => $user->id,
                'program_day_id' => $day?->id,
                'kind' => $minutes < 30 && $kind === 'daily' ? 'short' : $kind,
                'planned_minutes' => $minutes,
                'status' => DailySession::STATUS_IN_PROGRESS,
                'plan' => ['blocks' => $blocks, 'calendar_phase' => $calendarPhase, 'calibrating' => $calibrating],
                'seed' => $uuid,
                'started_at' => now(),
                'algorithm_version' => config('adaptive.version'),
            ]);
            foreach ($queue as $i => $entry) {
                $session->items()->create([
                    'position' => $i + 1,
                    'block' => $entry['block'],
                    'exercise_id' => $entry['exercise']->id,
                    'exercise_version_id' => $entry['exercise']->current_version_id,
                    'reason' => $entry['reason'],
                    'item_mode' => $entry['item_mode'] ?? 'independent',
                    'lesson_id' => $entry['lesson_id'] ?? null,
                    'ask_explanation' => $entry['ask_explanation'] ?? false,
                ]);
            }

            return $session;
        });
    }

    /** Integrated calibration runs during the first `adaptive.calibration.days` days of training (decision D1). */
    public function calibrating(User $user): bool
    {
        $first = $user->dailySessions()->min('started_at');
        if (! $first) {
            return true;
        }

        return CarbonImmutable::parse($first)->diffInDays(now()) < (int) config('adaptive.calibration.days');
    }

    /** Free practice of one library exercise, reusing the session engine (server-side hints, timing, idempotency). */
    public function startSingle(User $user, Exercise $exercise): DailySession
    {
        if ($exercise->status !== 'published') {
            abort(404);
        }
        if ($open = $this->openSession($user)) {
            if ($open->kind !== 'free') {
                throw new \DomainException('Termina o abandona tu sesión abierta antes de practicar ejercicios sueltos.');
            }
            $open->attempts()->exists() ? $this->complete($user, $open) : $this->abandon($user, $open);
        }
        $uuid = (string) Str::uuid();

        return DB::transaction(function () use ($user, $exercise, $uuid) {
            $session = DailySession::create([
                'uuid' => $uuid, 'user_id' => $user->id, 'kind' => 'free', 'planned_minutes' => 5,
                'status' => DailySession::STATUS_IN_PROGRESS,
                'plan' => ['blocks' => [['block' => 'library', 'label' => 'Biblioteca', 'minutes' => 5, 'skills' => [], 'review' => false]]],
                'seed' => $uuid, 'started_at' => now(), 'algorithm_version' => config('adaptive.version'),
            ]);
            $session->items()->create([
                'position' => 1, 'block' => 'library', 'exercise_id' => $exercise->id,
                'exercise_version_id' => $exercise->current_version_id, 'reason' => 'user_choice',
            ]);

            return $session;
        });
    }

    /**
     * Public payloads of the pending items after the current one, so the runner can continue offline.
     * Nothing is recorded: an item counts as shown only when the server presents it (or an answer arrives).
     *
     * @return list<array<string, mixed>>
     */
    public function upcoming(DailySession $session, ?SessionItem $current): array
    {
        if (! $session->isOpen() || ! $current) {
            return [];
        }

        return $session->items()->where('status', 'pending')->whereKeyNot($current->id)->get()
            ->map(fn (SessionItem $i) => $this->present($session, $i, false))->values()->all();
    }

    public function currentItem(DailySession $session): ?SessionItem
    {
        return $session->items()->where('status', 'pending')->first();
    }

    /** Public payload of an item, recording the first time it was shown. */
    public function present(DailySession $session, SessionItem $item, bool $recordShown = true): array
    {
        $this->assertItem($session, $item);
        if ($recordShown && $session->isOpen() && $item->status === 'pending' && ! $session->paused_at) {
            $this->recordEventOnce($session, $item, 'shown');
        }
        $version = $item->exerciseVersion()->with(['options', 'hints'])->first();
        $usedHints = AttemptEvent::where('session_item_id', $item->id)->where('type', 'hint')->whereNull('payload->source')->count();
        $lesson = $item->lesson_id ? $item->lesson()->with('topic')->first() : null;

        return [
            'item_id' => $item->id,
            'position' => $item->position,
            'block' => $item->block,
            'reason' => $item->reason,
            'status' => $item->status,
            'exercise' => $this->presenter->publicPayload($item->exercise, $version, $session->seed),
            'hints' => $version->hints->take($usedHints)->pluck('content')->values()->all(),
            'item_mode' => $item->item_mode,
            'ask_explanation' => (bool) $item->ask_explanation,
            'lesson' => $lesson?->toPublicArray(),
            'help' => $this->helpState($session, $item),
        ];
    }

    /**
     * Help ladder (AI_TUTOR_PERSONALIZATION.md §2): hints and the tutor are offered only after the learner wrote a
     * plan or after `adaptive.tutor_unlock_seconds` of active time on the item; guided items are always open.
     * "No-help mode" hides every aid until the answer.
     *
     * @return array{blocked: bool, unlocked: bool, unlock_in: int, plan_written: bool, no_help: bool}
     */
    public function helpState(DailySession $session, SessionItem $item): array
    {
        $noHelp = (bool) $session->user->settingsOrDefault()->no_help_mode;
        $events = AttemptEvent::where('session_item_id', $item->id)->whereIn('type', ['shown', 'plan'])->get(['type', 'occurred_at']);
        $plan = $events->contains('type', 'plan');
        $shown = $events->where('type', 'shown')->sortBy('occurred_at')->first()?->occurred_at;
        $elapsed = $shown ? (int) $shown->diffInSeconds(now()) : 0;
        if ($shown && $session->paused_at && $session->paused_at->gt($shown)) {
            $elapsed = (int) $shown->diffInSeconds($session->paused_at);
        }
        $wait = (int) config('adaptive.tutor_unlock_seconds');
        $unlocked = ! $noHelp && ($item->item_mode === 'guided' || $plan || $elapsed >= $wait);

        return ['blocked' => $noHelp, 'unlocked' => $unlocked, 'unlock_in' => $unlocked || $noHelp ? 0 : max(0, $wait - $elapsed),
            'plan_written' => $plan, 'no_help' => $noHelp];
    }

    /** Records the learner's plan ("mi plan", step 0 of the ladder). Unlocks the socratic question. */
    public function plan(User $user, DailySession $session, SessionItem $item, string $text): array
    {
        $this->assertWritable($session, $item);
        $text = trim($text);
        if (mb_strlen($text) < 10) {
            throw new \DomainException('Escribe tu plan en al menos una frase.');
        }
        $this->event($user, $session, $item, 'plan', ['text' => mb_substr($text, 0, 1000)]);

        return $this->helpState($session, $item);
    }

    public function assertHelpAllowed(DailySession $session, SessionItem $item): void
    {
        $help = $this->helpState($session, $item);
        if ($help['blocked']) {
            throw new \DomainException('El modo sin ayuda está activado: las ayudas aparecen después de responder.');
        }
        if (! $help['unlocked']) {
            throw new \DomainException("Primero intenta: escribe tu plan o espera {$help['unlock_in']} s.");
        }
    }

    /** Marks a lesson as read by the user (first view + count). */
    public function viewLesson(User $user, DailySession $session, SessionItem $item): void
    {
        $this->assertItem($session, $item);
        if (! $item->lesson_id) {
            return;
        }
        $view = LessonView::firstOrNew(['user_id' => $user->id, 'lesson_id' => $item->lesson_id], ['first_viewed_at' => now(), 'views' => 0]);
        $view->fill(['views' => $view->views + 1, 'last_viewed_at' => now()])->save();
    }

    public function hint(User $user, DailySession $session, SessionItem $item): array
    {
        $this->assertWritable($session, $item);
        $hints = $item->exerciseVersion->hints()->get();

        if ($item->item_mode !== 'guided') {
            $this->assertHelpAllowed($session, $item);
        } elseif ($user->settingsOrDefault()->no_help_mode) {
            $this->assertHelpAllowed($session, $item);
        }

        return DB::transaction(function () use ($user, $session, $item, $hints) {
            SessionItem::whereKey($item->id)->lockForUpdate()->first();
            $used = AttemptEvent::where('session_item_id', $item->id)->where('type', 'hint')->whereNull('payload->source')->count();
            if ($used >= $hints->count()) {
                throw new \DomainException('No quedan más pistas para este ejercicio.');
            }
            $this->event($user, $session, $item, 'hint', ['index' => $used + 1]);

            return ['index' => $used + 1, 'total' => $hints->count(), 'content' => $hints[$used]->content];
        });
    }

    /** Guided mode only: shows the solution; the attempt that follows is flagged answer_revealed. */
    public function reveal(User $user, DailySession $session, SessionItem $item): array
    {
        $this->assertWritable($session, $item);
        if (! $user->settingsOrDefault()->guided_mode && $item->item_mode !== 'guided') {
            throw new \DomainException('Mostrar la solución antes de responder solo está disponible en ejercicios guiados o en modo guiado.');
        }
        if ($user->settingsOrDefault()->no_help_mode) {
            throw new \DomainException('El modo sin ayuda está activado: las ayudas aparecen después de responder.');
        }
        $this->recordEventOnce($session, $item, 'reveal');
        $version = $item->exerciseVersion;

        return ['explanation' => $version->explanation, 'solution_steps' => $version->solution_steps ?? []];
    }

    /** @return array{attempt: ExerciseAttempt, duplicate: bool, feedback: array} */
    public function answer(User $user, DailySession $session, SessionItem $item, string $attemptUuid, array $response, ?int $clientMs = null, ?int $activeMs = null, string $source = 'online', ?CarbonImmutable $submittedAt = null, ?string $selfExplanation = null, bool $notesUsed = false): array
    {
        $this->assertItem($session, $item);
        // Idempotent replays of an already-recorded attempt are allowed even after completion.
        $existing = ExerciseAttempt::where('uuid', $attemptUuid)->where('user_id', $user->id)->exists();
        if (! $existing) {
            $this->assertWritable($session, $item, allowAnswered: true);
        }

        $result = $this->recorder->record($user, new RecordAttemptData(
            uuid: $attemptUuid,
            exercise: $item->exercise,
            version: $item->exerciseVersion,
            response: $response,
            mode: $session->kind === 'review' ? 'review' : 'practice',
            sessionItem: $item,
            clientResponseMs: $clientMs,
            clientActiveMs: $activeMs,
            submittedAt: $submittedAt,
            source: $source,
            selfExplanation: $selfExplanation,
            notesUsed: $notesUsed,
        ));

        $attempt = $result['attempt'];

        return $result + ['feedback' => $this->feedbackFor($attempt)];
    }

    public function feedbackFor(ExerciseAttempt $attempt): array
    {
        $attempt->loadMissing(['exercise', 'exerciseVersion.options']);

        return $this->presenter->feedback($attempt->exercise, $attempt->exerciseVersion, $attempt->response, [
            'is_correct' => $attempt->is_correct,
            'score' => (float) $attempt->score,
            'status' => $attempt->evaluation_status,
            'details' => $attempt->feedback()->where('kind', 'evaluator')->value('content')['details'] ?? [],
            'mistake_tag' => $attempt->mistake_tag,
        ]) + ['hints_used' => $attempt->hints_used, 'answer_revealed' => $attempt->answer_revealed, 'attempt_uuid' => $attempt->uuid,
            'error_category' => $attempt->error_category,
            'error_category_label' => $attempt->error_category ? ErrorCategory::from($attempt->error_category)->label() : null,
            'self_explanation' => $attempt->self_explanation];
    }

    public function skip(User $user, DailySession $session, SessionItem $item): void
    {
        $this->assertWritable($session, $item);
        $item->update(['status' => 'skipped']);
        $this->event($user, $session, $item, 'skip');
    }

    public function pause(User $user, DailySession $session): DailySession
    {
        $this->assertOpen($session);
        if (! $session->paused_at) {
            $session->update(['paused_at' => now()]);
            $this->event($user, $session, null, 'pause');
        }

        return $session;
    }

    public function resume(User $user, DailySession $session): DailySession
    {
        $this->assertOpen($session);
        if ($session->paused_at) {
            $session->update([
                'pause_seconds' => $session->pause_seconds + (int) $session->paused_at->diffInSeconds(now()),
                'paused_at' => null,
            ]);
            $this->event($user, $session, null, 'resume');
        }

        return $session;
    }

    /** @param array<string, string> $selfClassification attempt uuid => error category (decision D9) */
    public function complete(User $user, DailySession $session, ?string $reflection = null, array $selfClassification = []): DailySession
    {
        if ($session->status === DailySession::STATUS_COMPLETED) {
            return $session;
        }
        $this->assertOpen($session);
        if ($session->paused_at) {
            $this->resume($user, $session);
            $session->refresh();
        }

        DB::transaction(function () use ($user, $session, $reflection, $selfClassification) {
            $session->items()->where('status', 'pending')->update(['status' => 'skipped']);
            $ended = now();
            $wall = (int) $session->started_at->diffInSeconds($ended);
            $session->update([
                'status' => DailySession::STATUS_COMPLETED,
                'ended_at' => $ended,
                'active_seconds' => max(0, $wall - $session->pause_seconds),
                'reflection' => $reflection !== null ? Str::limit(trim($reflection), 2000, '') : null,
            ]);

            $this->storeSelfClassification($session, $selfClassification);
            $this->reviews->scheduleAfterSession($session);
            $this->finishCalibrationIfDue($user);
            if ($session->attempts()->exists()) {
                $this->streaks->registerActivity($user);
                if ($day = $session->programDay) {
                    if (in_array($day->status, ['planned', 'rescheduled'], true)) {
                        $day->update(['status' => 'completed']);
                    }
                }
            }
            $this->goals->refresh($user);
        });

        return $session->refresh();
    }

    /** Self-classification of errors (M3 reflection): stored as attempt feedback, the attempt itself is immutable. */
    private function storeSelfClassification(DailySession $session, array $selfClassification): void
    {
        $allowed = array_merge(['conceptual', 'procedural', 'interpretation', 'memory', 'attention', 'reasoning'], ['unknown']);
        foreach ($selfClassification as $uuid => $category) {
            if (! in_array($category, $allowed, true)) {
                continue;
            }
            $attempt = $session->attempts()->where('uuid', $uuid)->where('is_correct', false)->first();
            if ($attempt && ! $attempt->feedback()->where('kind', 'self_classification')->exists()) {
                $attempt->feedback()->create(['kind' => 'self_classification', 'content' => ['category' => $category]]);
            }
        }
    }

    /** Ends calibration for skills with enough independent evidence, or for all of them once the window closes. */
    public function finishCalibrationIfDue(User $user): void
    {
        $windowOver = ! $this->calibrating($user);
        foreach ($this->states->allStates($user)->whereNull('calibrated_at') as $state) {
            if ($windowOver || ($state->indicators['independent'] ?? 0) >= (int) config('adaptive.calibration.min_independent')) {
                $this->states->finishCalibration($user, $state->skill);
            }
        }
    }

    /** Failed attempts of the session, for the reflection's self-classification. */
    public function failedForReflection(DailySession $session): array
    {
        return $session->attempts()->where('is_correct', false)->with('exercise.topic')->orderBy('id')->get()
            ->map(fn (ExerciseAttempt $a) => [
                'attempt_uuid' => $a->uuid,
                'topic' => $a->exercise->topic->name,
                'error_category' => $a->error_category,
                'self_category' => $a->feedback()->where('kind', 'self_classification')->value('content')['category'] ?? null,
            ])->values()->all();
    }

    public function abandon(User $user, DailySession $session): DailySession
    {
        $this->assertOpen($session);
        $session->items()->where('status', 'pending')->update(['status' => 'skipped']);
        $session->update(['status' => DailySession::STATUS_ABANDONED, 'ended_at' => now(), 'paused_at' => null,
            'active_seconds' => max(0, (int) $session->started_at->diffInSeconds(now()) - $session->pause_seconds)]);
        $this->reviews->scheduleAfterSession($session);

        return $session;
    }

    /** Summary used by the results screen. */
    public function summary(DailySession $session): array
    {
        $attempts = $session->attempts()->with('exercise.skill')->get();
        $graded = $attempts->where('evaluation_status', 'graded');

        return [
            'answered' => $attempts->count(),
            'correct' => $graded->where('is_correct', true)->count(),
            'accuracy' => $graded->count() ? round($graded->where('is_correct', true)->count() / $graded->count(), 4) : null,
            'avg_score' => $graded->count() ? round((float) $graded->avg('score'), 4) : null,
            'hints_used' => (int) $attempts->sum('hints_used'),
            'skipped' => $session->items()->where('status', 'skipped')->count(),
            'active_seconds' => $session->active_seconds,
            'pause_seconds' => $session->pause_seconds,
            'by_skill' => $graded->groupBy(fn ($a) => $a->exercise->skill->name)->map(fn ($g, $name) => [
                'skill' => $name, 'answered' => $g->count(), 'correct' => $g->where('is_correct', true)->count(),
            ])->values()->all(),
            'mistakes' => $graded->where('is_correct', false)->whereNotNull('mistake_tag')->pluck('mistake_tag')->countBy()->sortDesc()->take(5)->all(),
            'error_categories' => $graded->where('is_correct', false)->whereNotNull('error_category')->pluck('error_category')->countBy()
                ->map(fn ($n, $c) => ['category' => $c, 'label' => ErrorCategory::from($c)->label(), 'count' => $n])->sortByDesc('count')->values()->all(),
            'failed' => $this->failedForReflection($session),
        ];
    }

    private function assertItem(DailySession $session, SessionItem $item): void
    {
        if ($item->daily_session_id !== $session->id) {
            abort(404);
        }
    }

    private function assertOpen(DailySession $session): void
    {
        if (! $session->isOpen()) {
            throw new \DomainException('La sesión ya está cerrada.');
        }
    }

    private function assertWritable(DailySession $session, SessionItem $item, bool $allowAnswered = false): void
    {
        $this->assertItem($session, $item);
        $this->assertOpen($session);
        if ($session->paused_at) {
            throw new \DomainException('La sesión está en pausa.');
        }
        if (! $allowAnswered && $item->status !== 'pending') {
            throw new \DomainException('Este ejercicio ya no está pendiente.');
        }
    }

    private function recordEventOnce(DailySession $session, SessionItem $item, string $type): void
    {
        DB::transaction(function () use ($session, $item, $type) {
            SessionItem::whereKey($item->id)->lockForUpdate()->first();
            if (! AttemptEvent::where('session_item_id', $item->id)->where('type', $type)->exists()) {
                $this->event($session->user, $session, $item, $type);
            }
        });
    }

    private function event(User $user, DailySession $session, ?SessionItem $item, string $type, ?array $payload = null): void
    {
        AttemptEvent::create([
            'user_id' => $user->id, 'daily_session_id' => $session->id, 'session_item_id' => $item?->id,
            'type' => $type, 'payload' => $payload, 'occurred_at' => now(),
        ]);
    }
}
