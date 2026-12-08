<?php

namespace App\Domain\Assessment;

use App\Domain\Adaptive\SkillStateService;
use App\Domain\Exercise\AttemptRecorder;
use App\Domain\Exercise\Data\RecordAttemptData;
use App\Domain\Exercise\Exceptions\AttemptConflictException;
use App\Domain\Exercise\ExercisePresenter;
use App\Domain\LearningPlan\ProgramBuilder;
use App\Domain\Training\StreakService;
use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\AssessmentItem;
use App\Models\ExerciseAttempt;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Runs internal assessments. No feedback is shown until the assessment is finished, conditions are stored
 * with the attempt, and results are internal 0–100 scores per section (never IQ, percentiles or diagnoses).
 */
class AssessmentService
{
    public const CONDITION_KEYS = ['sleep_hours', 'energy', 'stress', 'distractions', 'device', 'notes'];

    public function __construct(
        private readonly AttemptRecorder $recorder,
        private readonly ExercisePresenter $presenter,
        private readonly SkillStateService $states,
        private readonly ProgramBuilder $programs,
        private readonly StreakService $streaks,
        private readonly AssessmentBuilder $builder,
        private readonly DifficultyModel $model,
    ) {}

    /**
     * Personal assessments available now (ASSESSMENT_STRATEGY.md): this week's review, the monthly forms whose day
     * has arrived (day 30/60/90 of the program, or of training when there is no program) and their last attempts.
     *
     * @return list<array{code: string, title: string, kind: string, description: string, minutes: int, due: bool, assessment: ?Assessment, last: ?AssessmentAttempt, completed: int}>
     */
    public function available(User $user): Collection
    {
        $rows = collect();
        $weekly = Assessment::where('code', AssessmentBuilder::weeklyCode($user))->where('user_id', $user->id)->first();
        $rows->push($this->row($user, 'weekly', 'Revisión semanal', 'weekly', 10,
            'Diez minutos (sábado, dentro de M3): variantes nuevas, retención, transferencia y una explicación breve.', true, $weekly));

        $day = $this->trainingDay($user);
        foreach (AssessmentBuilder::MONTHLY as $kind => $form) {
            $milestone = (int) substr($kind, 3);
            $assessment = Assessment::where('code', AssessmentBuilder::monthlyCode($user, $kind))->where('user_id', $user->id)->first();
            if ($assessment || $day >= $milestone - 2) {
                $rows->push($this->row($user, $kind, "Evaluación del día {$milestone} · Forma {$form}", $kind, 60,
                    'Dos bloques de 30 minutos con formas paralelas: mismas familias de ítems, datos distintos.', $day >= $milestone - 2, $assessment));
            }
        }

        return $rows;
    }

    /** Day of the program (or of training, without a program); 0 before starting. */
    public function trainingDay(User $user): int
    {
        if ($program = $user->activeProgram()) {
            return $this->programs->dayNumber($program, CarbonImmutable::now($user->timezone()));
        }
        $first = $user->dailySessions()->min('started_at');

        return $first ? (int) CarbonImmutable::parse($first)->diffInDays(now()) + 1 : 0;
    }

    private function row(User $user, string $code, string $title, string $kind, int $minutes, string $description, bool $due, ?Assessment $assessment): array
    {
        $attempts = $assessment ? $user->assessmentAttempts()->where('assessment_id', $assessment->id)->latest('id')->get() : collect();

        return ['code' => $code, 'title' => $assessment->title ?? $title, 'kind' => $kind, 'description' => $assessment->description ?? $description,
            'minutes' => $minutes, 'due' => $due, 'assessment' => $assessment, 'last' => $attempts->first(),
            'completed' => $attempts->where('status', 'completed')->count(),
            'sections' => $assessment ? $assessment->sections()->count() : null];
    }

    /** Builds (once) the user's form for the code and starts or resumes its attempt. */
    public function startPersonal(User $user, string $code, array $conditions): AssessmentAttempt
    {
        $assessment = match (true) {
            $code === 'weekly' => $this->builder->weekly($user),
            isset(AssessmentBuilder::MONTHLY[$code]) => $this->builder->monthly($user, $code),
            default => abort(404),
        };
        if (! $assessment) {
            throw new \DomainException('No hay ejercicios nuevos suficientes para construir esta evaluación.');
        }

        return $this->start($user, $assessment, $conditions);
    }

    public function start(User $user, Assessment $assessment, array $conditions): AssessmentAttempt
    {
        if (in_array($assessment->kind, ['external_baseline', 'external_followup'], true) || $assessment->status !== 'active'
            || ($assessment->user_id !== null && $assessment->user_id !== $user->id)) {
            abort(404);
        }
        if ($open = $user->assessmentAttempts()->where('assessment_id', $assessment->id)->where('status', 'in_progress')->first()) {
            return $open;
        }

        return AssessmentAttempt::create([
            'user_id' => $user->id,
            'assessment_id' => $assessment->id,
            'status' => 'in_progress',
            'conditions' => array_intersect_key($conditions, array_flip(self::CONDITION_KEYS)) + ['timezone' => $user->timezone()],
            'started_at' => now(),
        ]);
    }

    /** Ordered items with public payloads and answered flags (no correctness before finishing). */
    public function items(AssessmentAttempt $attempt): array
    {
        $answered = $attempt->exerciseAttempts()->pluck('exercise_version_id')->flip();
        $items = $this->orderedItems($attempt->assessment);

        return $items->map(fn (AssessmentItem $item, $i) => [
            'item_id' => $item->id,
            'index' => $i + 1,
            'section' => $item->section->title,
            'answered' => $answered->has($item->exercise_version_id),
            'exercise' => $this->presenter->publicPayload($item->exerciseVersion->exercise, $item->exerciseVersion, $attempt->uuid),
        ])->values()->all();
    }

    public function answer(User $user, AssessmentAttempt $attempt, AssessmentItem $item, string $attemptUuid, array $response, ?int $clientMs = null): ExerciseAttempt
    {
        if ($item->section->assessment_id !== $attempt->assessment_id) {
            abort(404);
        }
        $existing = ExerciseAttempt::where('uuid', $attemptUuid)->first();
        if (! $existing) {
            if ($attempt->status !== 'in_progress') {
                throw new \DomainException('La evaluación ya está terminada.');
            }
            if ($attempt->exerciseAttempts()->where('exercise_version_id', $item->exercise_version_id)->exists()) {
                throw new AttemptConflictException('Esta pregunta ya fue respondida.');
            }
        }
        $version = $item->exerciseVersion;

        return $this->recorder->record($user, new RecordAttemptData(
            uuid: $attemptUuid,
            exercise: $version->exercise,
            version: $version,
            response: $response,
            mode: 'assessment',
            assessmentAttempt: $attempt,
            clientResponseMs: $clientMs,
        ))['attempt'];
    }

    /**
     * @param  array{tab_switches?: int, hidden_seconds?: int}  $observed  conditions recorded by the browser (D10)
     */
    public function finish(User $user, AssessmentAttempt $attempt, array $observed = []): AssessmentAttempt
    {
        if ($attempt->status === 'completed') {
            return $attempt;
        }

        DB::transaction(function () use ($user, $attempt, $observed) {
            $assessment = $attempt->assessment()->with('sections.items.exerciseVersion', 'sections.skill')->first();
            $byVersion = $attempt->exerciseAttempts()->get()->keyBy('exercise_version_id');
            $difficulties = $this->model->difficulties($assessment->sections->flatMap(fn ($s) => $s->items->map(fn ($i) => $i->exerciseVersion->exercise_id))->unique()->values()->all());

            foreach ($assessment->sections as $section) {
                $raw = 0.0;
                $max = 0.0;
                $answered = 0;
                $responses = [];
                $calibrated = 0;
                foreach ($section->items as $item) {
                    $max += (float) $item->weight;
                    $b = $difficulties[$item->exerciseVersion->exercise_id] ?? ['b' => 0.0, 'attempts' => 0];
                    $calibrated += $b['attempts'] >= DifficultyModel::MIN_ATTEMPTS_FOR_CALIBRATED ? 1 : 0;
                    $a = $byVersion->get($item->exercise_version_id);
                    // Unanswered items count as 0 in the score and in θ.
                    $responses[] = ['score' => $a ? (float) $a->score : 0.0, 'b' => $b['b']];
                    if ($a) {
                        $raw += (float) $a->score * (float) $item->weight;
                        $answered++;
                    }
                }
                $theta = $this->model->theta($responses);
                $normalized = $max > 0 ? round($raw / $max * 100, 2) : 0;
                $attempt->results()->create([
                    'assessment_section_id' => $section->id,
                    'skill_id' => $section->skill_id,
                    'raw_score' => round($raw, 3),
                    'max_score' => $max,
                    'normalized' => $normalized,
                    'details' => ['answered' => $answered, 'items' => $section->items->count(), 'theta' => $theta['theta'], 'theta_se' => $theta['se'],
                        'calibrated_items' => $calibrated],
                ]);
            }

            $conditions = (array) $attempt->conditions + [
                'tab_switches' => max(0, min(1000, (int) ($observed['tab_switches'] ?? 0))),
                'hidden_seconds' => max(0, min(86400, (int) ($observed['hidden_seconds'] ?? 0))),
                'active_minutes' => (int) round($attempt->started_at->diffInSeconds(now()) / 60),
            ];
            $attempt->update(['status' => 'completed', 'completed_at' => now(), 'conditions' => $conditions]);

            if (in_array($assessment->kind, ['day30', 'day60', 'day90'], true) && ($program = $user->activeProgram())) {
                $program->currentVersion?->days()->where('day_type', 'assessment')
                    ->whereJsonContains('focus->assessment', $assessment->kind)
                    ->whereIn('status', ['planned', 'rescheduled'])->update(['status' => 'completed']);
            }
            if ($byVersion->isNotEmpty()) {
                $this->streaks->registerActivity($user);
            }
        });

        return $attempt->refresh();
    }

    /** Results with per-item review (only after finishing) and, if comparable, the equivalent earlier attempt. */
    public function report(User $user, AssessmentAttempt $attempt): array
    {
        $attempt->load(['assessment', 'results.section', 'results.skill']);
        $items = $attempt->status === 'completed' ? $this->orderedItems($attempt->assessment)->map(function (AssessmentItem $item) use ($attempt) {
            $ea = $attempt->exerciseAttempts()->where('exercise_version_id', $item->exercise_version_id)->first();
            $version = $item->exerciseVersion;

            return [
                'section' => $item->section->title,
                'prompt' => $version->prompt,
                'answered' => (bool) $ea,
                'score' => $ea ? (float) $ea->score : 0,
                'is_correct' => $ea?->is_correct,
                'explanation' => $version->explanation,
                'correct_response' => $ea ? $this->presenter->feedback($version->exercise, $version, $ea->response, ['is_correct' => $ea->is_correct, 'score' => (float) $ea->score, 'status' => $ea->evaluation_status])['correct_response'] : null,
            ];
        })->values()->all() : [];

        $comparison = $this->monthlyComparison($user, $attempt);

        return [
            'uuid' => $attempt->uuid,
            'status' => $attempt->status,
            'title' => $attempt->assessment->title,
            'kind' => $attempt->assessment->kind,
            'started_at' => $attempt->started_at?->toIso8601String(),
            'completed_at' => $attempt->completed_at?->toIso8601String(),
            'conditions' => $attempt->conditions,
            'disclaimer' => 'Puntuación interna de habilidades entrenadas (0–100). No es CI, percentil ni diagnóstico.',
            'overall' => $attempt->results->count() ? round((float) $attempt->results->avg('normalized'), 1) : null,
            'results' => $attempt->results->map(fn ($r) => [
                'section' => $r->section?->title ?? $r->skill?->name, 'skill' => $r->skill?->name,
                'normalized' => (float) $r->normalized, 'details' => $r->details,
                'theta' => $r->details['theta'] ?? null, 'theta_se' => $r->details['theta_se'] ?? null,
            ])->values()->all(),
            'items' => $items,
            'comparison' => $comparison,
        ];
    }

    /**
     * Monthly forms are compared with the previous completed monthly form, section by section, with the
     * difficulty-adjusted θ and an 80 % interval of the change (ASSESSMENT_STRATEGY.md §4).
     */
    private function monthlyComparison(User $user, AssessmentAttempt $attempt): ?array
    {
        if (! isset(AssessmentBuilder::MONTHLY[$attempt->assessment->kind]) || $attempt->status !== 'completed') {
            return null;
        }
        $earlier = $user->assessmentAttempts()->where('status', 'completed')->where('id', '<', $attempt->id)
            ->whereHas('assessment', fn ($q) => $q->where('user_id', $user->id)->whereIn('kind', array_keys(AssessmentBuilder::MONTHLY))->where('kind', '!=', $attempt->assessment->kind))
            ->with(['assessment', 'results.section'])->latest('id')->first();
        if (! $earlier) {
            return null;
        }
        $before = $earlier->results->keyBy(fn ($r) => $r->section?->title);
        $rows = [];
        $orientative = false;
        foreach ($attempt->results as $r) {
            $title = $r->section?->title;
            $prev = $before->get($title);
            $t1 = $prev->details['theta'] ?? null;
            $t2 = $r->details['theta'] ?? null;
            $delta = $t1 !== null && $t2 !== null ? round($t2 - $t1, 2) : null;
            $se = $delta !== null ? sqrt(($prev->details['theta_se'] ?? 1) ** 2 + ($r->details['theta_se'] ?? 1) ** 2) : null;
            $orientative = $orientative || (($r->details['calibrated_items'] ?? 0) < ($r->details['items'] ?? 0));
            $rows[] = [
                'skill' => $title,
                'before' => $prev ? (float) $prev->normalized : null,
                'after' => (float) $r->normalized,
                'delta_theta' => $delta,
                'interval' => $delta !== null ? [round($delta - 1.2816 * $se, 2), round($delta + 1.2816 * $se, 2)] : null,
                'clear' => $delta !== null && abs($delta) > 1.2816 * $se,
            ];
        }

        return [
            'label' => $earlier->assessment->title,
            'date' => $earlier->completed_at?->toDateString(),
            'note' => 'Comparación entre formas paralelas (mismas familias, datos distintos), ajustada por dificultad con p = σ(θ − b). '
                .'Δθ con intervalo al 80 %; un cambio es claro solo si el intervalo no incluye el 0.'
                .($orientative ? ' Varias familias tienen todavía pocos intentos: la equivalencia de las formas no está verificada y la comparación es orientativa.' : ''),
            'rows' => $rows,
        ];
    }

    private function orderedItems(Assessment $assessment): Collection
    {
        return $assessment->sections()->with(['items.exerciseVersion.exercise.topic', 'items.exerciseVersion.exercise.skill', 'items.exerciseVersion.options', 'items.exerciseVersion.hints'])
            ->orderBy('position')->get()
            ->flatMap(fn ($s) => $s->items->sortBy('position')->each(fn ($i) => $i->setRelation('section', $s)));
    }
}
