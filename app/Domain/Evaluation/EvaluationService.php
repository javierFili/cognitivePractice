<?php

namespace App\Domain\Evaluation;

use App\Domain\Assessment\AssessmentService;
use App\Domain\Assessment\BaselineService;
use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\AssessmentSection;
use App\Models\EvaluationResponse;
use App\Models\Skill;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Cognitive Evaluation (docs/COGNITIVE_TEST_INTEGRATION.md). The test engine runs in the browser; the server decides
 * form and seed, stores the engine snapshot after every answer (resumable on any device), verifies the finished
 * session with the same engine and stores item-level responses and per-module results.
 *
 * Evaluation results are internal performance indicators on the test's tasks. They are NEVER a prior, never change
 * mastery, difficulty or levels (EvaluationFocusService only adjusts the share of M3), and never IQ or percentiles.
 */
class EvaluationService
{
    public const KIND = 'cognitive_evaluation';

    public const CODE = 'cognitive-evaluation';

    public function __construct(
        private readonly EvaluationScoringVerifier $verifier,
        private readonly EvaluationFocusService $focus,
        private readonly AssessmentService $assessments,
    ) {}

    public static function moduleLabel(string $moduleId): string
    {
        $key = config("cognitive.evaluation.modules.{$moduleId}");

        return $key ? (BaselineService::MODULES[$key] ?? $moduleId) : ($moduleId === 'creativity' ? 'Creatividad (fuera del índice)' : $moduleId);
    }

    /** The assessment row of the current engine version, with one section per test module. */
    public function assessment(): Assessment
    {
        $version = EngineManifest::version();
        [$major, $minor, $patch] = array_map('intval', array_pad(explode('.', $version), 3, 0));
        $assessment = Assessment::firstOrCreate(['code' => self::CODE, 'version' => $major * 10000 + $minor * 100 + $patch], [
            'kind' => self::KIND,
            'title' => 'Evaluación Cognitiva',
            'description' => 'Test experimental de 12 módulos adaptativos más creatividad. Indicadores internos de rendimiento en estas tareas.',
            'criteria' => ['engine_version' => $version, 'scale' => '0–100 interno del test (θ, EAP)',
                'disclaimer' => 'No es un CI, un percentil, un diagnóstico ni una prueba psicométrica validada.'],
            'time_limit_minutes' => 120,
        ]);
        if ($assessment->sections()->doesntExist()) {
            $position = 0;
            foreach (config('cognitive.evaluation.modules') as $moduleId => $baselineKey) {
                $assessment->sections()->create([
                    'title' => self::moduleLabel($moduleId), 'position' => ++$position,
                    'skill_id' => $baselineKey ? Skill::where('baseline_key', $baselineKey)->orderBy('sort')->value('id') : null,
                    'scoring' => ['module_id' => $moduleId, 'baseline_key' => $baselineKey],
                ]);
            }
        }

        return $assessment;
    }

    /** Completed evaluations (platform, imported and legacy external records), oldest first. */
    public function history(User $user): Collection
    {
        $attempts = $user->assessmentAttempts()
            ->whereHas('assessment', fn ($q) => $q->whereIn('kind', [self::KIND, 'external_baseline', 'external_followup']))
            ->where('status', 'completed')->with(['assessment:id,kind,title', 'results'])
            ->orderBy('completed_at')->orderBy('id')->get();

        // The PDF-only record of Form A is superseded once the full session of that day is imported (decision D19).
        $importedDates = $attempts->where('source', 'imported_json')->where('form', 'A')->map(fn ($a) => $a->started_at?->toDateString())->filter()->all();

        return $attempts->reject(fn ($a) => $a->assessment->kind === 'external_baseline'
            && in_array($a->conditions['date'] ?? $a->completed_at?->toDateString(), $importedDates, true))->values();
    }

    public function active(User $user): ?AssessmentAttempt
    {
        return $user->assessmentAttempts()->where('status', 'in_progress')
            ->whereHas('assessment', fn ($q) => $q->where('kind', self::KIND))->latest('id')->first();
    }

    /** Form and timing policy (decision D20). */
    public function policy(User $user): array
    {
        $history = $this->history($user);
        $last = $history->last();
        $forms = $history->map(fn ($a) => self::formOf($a))->filter()->values();
        $nextForm = $forms->isEmpty() ? 'A' : ($forms->last() === 'A' ? 'B' : 'A');
        $day = $this->assessments->trainingDay($user);
        $tz = $user->timezone();
        $lastDate = $last?->completed_at ? CarbonImmutable::parse($last->completed_at)->setTimezone($tz) : null;
        $recommended = $lastDate?->addDays((int) config('cognitive.evaluation.min_days_between'))->startOfDay();
        $formBDay = (int) config('cognitive.evaluation.form_b_day');
        $today = CarbonImmutable::now($tz)->startOfDay();
        $early = false;
        $reason = null;
        if ($nextForm === 'B' && $forms->count() === 1 && $day < $formBDay) {
            $early = true;
            $reason = "La Forma B está prevista para el día {$formBDay} de entrenamiento (hoy es el día {$day}).";
        } elseif ($recommended && $today->lt($recommended)) {
            $early = true;
            $reason = 'Se recomiendan al menos '.config('cognitive.evaluation.min_days_between').' días entre evaluaciones (próxima fecha recomendada: '.$recommended->toDateString().').';
        }

        return [
            'next_form' => $nextForm,
            'exposure' => $forms->filter(fn ($f) => $f === $nextForm)->count(),
            'last_date' => $lastDate?->toDateString(),
            'recommended_from' => $recommended?->toDateString(),
            'training_day' => $day,
            'early' => $early,
            'early_reason' => $reason,
        ];
    }

    public static function formOf(AssessmentAttempt $attempt): ?string
    {
        return $attempt->form ?? match ($attempt->assessment?->kind) {
            'external_baseline' => 'A',
            'external_followup' => 'B',
            default => $attempt->conditions['form'] ?? null,
        };
    }

    /** @param list<string>|null $modules */
    public function start(User $user, ?array $modules, array $conditions = []): AssessmentAttempt
    {
        if ($active = $this->active($user)) {
            return $active;
        }
        $policy = $this->policy($user);
        $valid = array_keys(config('cognitive.evaluation.modules'));
        $modules = $modules ? array_values(array_intersect($valid, $modules)) : $valid;

        return AssessmentAttempt::create([
            'user_id' => $user->id,
            'assessment_id' => $this->assessment()->id,
            'status' => 'in_progress',
            'form' => $policy['next_form'],
            'seed' => random_int(1, 4294967295),
            'engine_version' => EngineManifest::version(),
            'source' => 'platform',
            'conditions' => $conditions + ['modules' => $modules, 'exposure' => $policy['exposure'], 'early' => $policy['early'],
                'training_day' => $policy['training_day']],
            'started_at' => now(),
        ]);
    }

    /** Current engine snapshot as stored: ['seq' => int, 'session' => array] or null. */
    public static function snapshot(AssessmentAttempt $attempt): ?array
    {
        $raw = AssessmentAttempt::whereKey($attempt->id)->value('engine_state');

        return $raw ? json_decode($raw, true) : null;
    }

    /**
     * Stores the engine snapshot (idempotent: an older or equal sequence number is ignored).
     *
     * @return array{saved: bool, seq: int}
     */
    public function saveState(User $user, AssessmentAttempt $attempt, int $seq, array $session, array $conditions = []): array
    {
        return DB::transaction(function () use ($attempt, $seq, $session, $conditions) {
            $attempt = AssessmentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($attempt->status !== 'in_progress') {
                throw new ConflictHttpException('La evaluación ya no está en curso.');
            }
            $this->assertSessionMatches($attempt, $session);
            $current = self::snapshot($attempt);
            if ($current && (int) $current['seq'] >= $seq) {
                return ['saved' => false, 'seq' => (int) $current['seq']];
            }
            $attempt->forceFill([
                'engine_state' => json_encode(['seq' => $seq, 'session' => $session], JSON_UNESCAPED_UNICODE),
                'state_saved_at' => now(),
                'conditions' => array_merge($attempt->conditions ?? [], $this->cleanConditions($conditions)),
            ])->save();

            return ['saved' => true, 'seq' => $seq];
        });
    }

    /** Verifies and stores a finished session. Returns the completed attempt (idempotent). */
    public function finish(User $user, AssessmentAttempt $attempt, array $session, array $conditions = []): AssessmentAttempt
    {
        if ($attempt->status === 'completed') {
            return $attempt;
        }
        if ($attempt->status !== 'in_progress') {
            throw new ConflictHttpException('La evaluación ya no está en curso.');
        }
        $this->assertSessionMatches($attempt, $session);
        if (($session['status'] ?? null) !== 'finished' || ! is_array($session['results'] ?? null)) {
            throw new ConflictHttpException('La sesión no está terminada.');
        }
        $verification = $this->verifier->verify($session);

        $attempt = DB::transaction(function () use ($attempt, $session, $conditions, $verification) {
            $attempt = AssessmentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($attempt->status === 'completed') {
                return $attempt;
            }
            $attempt->forceFill([
                'engine_state' => json_encode(['seq' => PHP_INT_MAX, 'session' => $session], JSON_UNESCAPED_UNICODE),
                'conditions' => array_merge($attempt->conditions ?? [], $this->cleanConditions($conditions), [
                    'interruptions' => (int) ($session['interruptions'] ?? 0), 'discards' => (int) ($session['discards'] ?? 0),
                    'active_ms' => (int) ($session['activeMs'] ?? 0),
                ]),
            ])->save();
            $this->persistResults($attempt, $session, $verification);

            return $attempt->refresh();
        });

        $this->focus->fromEvaluation($user, $attempt);

        return $attempt;
    }

    public function abandon(AssessmentAttempt $attempt): void
    {
        if ($attempt->status === 'in_progress') {
            $attempt->update(['status' => 'abandoned', 'completed_at' => now()]);
        }
    }

    /**
     * Writes results and item-level responses. Uses the server verification when available; otherwise the client's
     * own scoring (scoring_status = client_scored).
     */
    public function persistResults(AssessmentAttempt $attempt, array $session, ?array $verification): void
    {
        $ok = is_array($verification) && ($verification['ok'] ?? false);
        $modules = $ok ? $verification['modules'] : ($session['results']['modules'] ?? []);
        $global = $ok ? $verification['global'] : ($session['results']['global'] ?? []);
        $status = $ok ? ($verification['mismatches'] === [] ? 'server_verified' : 'mismatch') : 'client_scored';
        $assessment = $attempt->assessment ?? $this->assessment();
        $sections = $assessment->sections()->get()->keyBy(fn (AssessmentSection $s) => $s->scoring['module_id'] ?? $s->title);

        $attempt->results()->delete();
        EvaluationResponse::where('assessment_attempt_id', $attempt->id)->delete();

        foreach ($modules as $moduleId => $summary) {
            $section = $sections->get($moduleId);
            if (! $section || ! is_array($summary)) {
                continue;
            }
            $score = $summary['score'] ?? null;
            $attempt->results()->create([
                'assessment_section_id' => $section->id,
                'raw_score' => (float) ($summary['correct'] ?? 0),
                'max_score' => (float) ($summary['n'] ?? 0),
                'normalized' => $score === null ? null : max(0, min(100, (float) $score)),
                'details' => ['module_id' => $moduleId, 'baseline_key' => $section->scoring['baseline_key'] ?? null,
                    'band' => $ok ? ($verification['bands'][$moduleId] ?? null) : null] + $this->slimSummary($summary),
            ]);
        }

        $responses = $ok ? $verification['responses'] : $this->clientResponses($session);
        $now = now();
        foreach (array_chunk($responses, 200) as $chunk) {
            EvaluationResponse::insert(array_map(fn ($r) => [
                'uuid' => (string) Str::uuid(), 'user_id' => $attempt->user_id, 'assessment_attempt_id' => $attempt->id,
                'module_id' => $r['module_id'], 'step' => $r['step'], 'item_ref' => json_encode($r['item_ref']),
                'item_id' => $r['item_id'] ?? null, 'level' => (int) $r['level'], 'response' => json_encode($r['response']),
                'correct' => $r['correct'], 'partial' => $r['partial'] ?? null, 'rt_ms' => $r['rt_ms'] ?? null,
                'omitted' => (bool) ($r['omitted'] ?? false), 'timed_out' => (bool) ($r['timed_out'] ?? false),
                'error_type' => $r['error_type'] ?? null, 'source' => $attempt->source === 'platform' ? 'online' : $attempt->source, 'created_at' => $now,
            ], $chunk));
        }

        $attempt->forceFill([
            'status' => 'completed',
            'completed_at' => $attempt->completed_at ?? now(),
            'scoring_status' => $status,
            'global_index' => isset($global['value']) ? (float) $global['value'] : null,
            'global_index_se' => isset($global['se']) ? (float) $global['se'] : null,
            'conditions' => array_merge($attempt->conditions ?? [], [
                'global' => array_intersect_key($global, array_flip(['value', 'n', 'total', 'complete', 'valueNoSpeed', 'nNoSpeed', 'se'])),
                'analysis' => $ok ? $this->slimAnalysis($verification['analysis'] ?? null) : null,
                'mismatches' => $ok ? array_slice($verification['mismatches'], 0, 20) : null,
            ]),
        ])->save();
    }

    private function assertSessionMatches(AssessmentAttempt $attempt, array $session): void
    {
        if ((int) ($session['seed'] ?? -1) !== (int) $attempt->seed || ($session['form'] ?? null) !== $attempt->form) {
            throw new ConflictHttpException('La sesión no corresponde a esta evaluación (semilla o forma distintas).');
        }
    }

    private function cleanConditions(array $conditions): array
    {
        $allowed = ['tab_leaves', 'hidden_seconds', 'device', 'viewport', 'notes', 'pauses', 'offline_segments'];

        return array_intersect_key(array_filter($conditions, fn ($v) => $v !== null && $v !== ''), array_flip($allowed));
    }

    /** Client-side records → response rows (fallback without Node). */
    private function clientResponses(array $session): array
    {
        $rows = [];
        foreach ($session['moduleIds'] ?? [] as $moduleId) {
            foreach ($session['modules'][$moduleId]['records'] ?? [] as $i => $r) {
                $rows[] = ['module_id' => $moduleId, 'step' => $i, 'item_ref' => $r['ref'] ?? [], 'item_id' => $r['itemId'] ?? null,
                    'level' => (int) ($r['level'] ?? 1), 'response' => ['value' => $r['value'] ?? null], 'correct' => (bool) ($r['correct'] ?? false),
                    'partial' => $r['partial'] ?? null, 'rt_ms' => $r['rt'] ?? null, 'omitted' => (bool) ($r['omitted'] ?? false),
                    'timed_out' => (bool) ($r['timedOut'] ?? false), 'error_type' => $r['error']['type'] ?? null];
            }
        }

        return $rows;
    }

    private function slimSummary(array $s): array
    {
        return array_intersect_key($s, array_flip([
            'n', 'correct', 'omitted', 'timeouts', 'errors', 'accuracy', 'byLevel', 'theta', 'se', 'score', 'scoreLow', 'scoreHigh', 'seScore',
            'meanRt', 'medianRt', 'totalTime', 'maxLevelCorrect', 'finalLevel', 'breakLevel', 'inversions', 'errorTypes', 'relTimeCorrect',
            'relTimeWrong', 'blocks', 'speedIndex', 'accuracyIndex', 'scoringVersion', 'tasks', 'fluency', 'flexibility', 'originality',
        ]));
    }

    private function slimAnalysis(?array $a): ?array
    {
        return $a === null ? null : array_intersect_key($a, array_flip(['mean', 'strengths', 'weaknesses', 'ranked', 'errorTotals', 'curve', 'globalBreak', 'repeated', 'speedAcc', 'inconsistent',
            'precipTotal', 'knowledgeLoad', 'observations', 'caveats', 'totalItems', 'discarded', 'wallTime', 'dominantErrors', 'totalCorrect', 'totalTime']));
    }
}
