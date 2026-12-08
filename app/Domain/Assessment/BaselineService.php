<?php

namespace App\Domain\Assessment;

use App\Domain\Adaptive\SkillStateService;
use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Records an EXTERNAL evaluation as an orientative baseline (PROJECT_MASTER_PROMPT §5): stored as an
 * assessment attempt of kind external_baseline with its conditions, and used only as a Bayesian prior
 * (4 pseudo-observations) that real practice quickly outweighs. Never converted to clinical scales.
 */
class BaselineService
{
    public function __construct(private readonly SkillStateService $states) {}

    /**
     * @param  array<string, int|float>  $scores  baseline_key => 0..100
     * @param  array<string, array<string, mixed>>  $details  baseline_key => extra data (SE, correct, max level…)
     */
    public function recordExternalBaseline(User $user, array $scores, array $conditions = [], array $details = []): AssessmentAttempt
    {
        return DB::transaction(function () use ($user, $scores, $conditions, $details) {
            $assessment = Assessment::firstOrCreate(['code' => 'external-baseline', 'version' => 1], [
                'kind' => 'external_baseline',
                'title' => 'Línea base externa (orientativa)',
                'description' => 'Resultados de una evaluación experimental externa, registrados como punto de partida orientativo.',
                'criteria' => ['scale' => '0–100 interno', 'disclaimer' => 'No es CI, percentil ni diagnóstico. No es comparable con las evaluaciones internas.'],
            ]);

            $attempt = AssessmentAttempt::create([
                'user_id' => $user->id, 'assessment_id' => $assessment->id, 'status' => 'completed',
                'conditions' => $conditions, 'started_at' => now(), 'completed_at' => now(),
            ]);

            foreach ($scores as $key => $score) {
                $score = max(0, min(100, (float) $score));
                $skills = Skill::where('baseline_key', $key)->get();
                foreach ($skills as $skill) {
                    $attempt->results()->create([
                        'skill_id' => $skill->id, 'raw_score' => $score, 'max_score' => 100, 'normalized' => $score,
                        'details' => ['baseline_key' => $key] + ($details[$key] ?? []),
                    ]);
                    $state = $this->states->stateFor($user, $skill);
                    // ADAPTIVE_ENGINE_SPEC.md §7: skills with an explicit prior (e.g. code reading, the four maths skills)
                    // do not take the external score; the rest take it clamped to [0.15, 0.60] (m0 = 4).
                    $explicit = config('adaptive.skill_priors.'.$skill->code) !== null;
                    if (! $explicit && ! in_array($state->prior_source, ['diagnostic', 'calibration'], true)) {
                        [$lo, $hi] = config('adaptive.baseline_clamp');
                        $this->states->setPrior($user, $skill, max($lo, min($hi, $score / 100)), 'external_baseline');
                    }
                    if ($initial = config('adaptive.initial_difficulty.'.$skill->code)) {
                        $this->states->setInitialDifficulty($user, $skill, (int) $initial);
                    }
                }
            }

            return $attempt;
        });
    }

    public const MODULES = [
        'logical_reasoning' => 'Razonamiento lógico', 'abstract_reasoning' => 'Razonamiento abstracto', 'mathematics' => 'Matemáticas',
        'verbal_reasoning' => 'Razonamiento verbal', 'spatial_2d' => 'Espacial 2D', 'spatial_3d' => 'Espacial 3D',
        'working_memory' => 'Memoria de trabajo', 'visual_memory' => 'Memoria visual', 'attention' => 'Atención',
        'processing_speed' => 'Velocidad de procesamiento', 'critical_thinking' => 'Pensamiento crítico',
        'computational_thinking' => 'Pensamiento computacional',
    ];

    /** Interpretable changes per the external report (ASSESSMENT_STRATEGY.md §2 bis). */
    public const MODULE_THRESHOLD = 25;

    public const GLOBAL_THRESHOLD = 10;

    /**
     * Form B of the external instrument (decision D16): an independent check at day 90. Stored apart and NEVER used
     * as a prior or mixed with internal scores.
     *
     * @param  array<string, int|float>  $scores  module key => 0..100
     */
    public function recordFormB(User $user, array $scores, ?float $globalIndex, array $conditions = []): AssessmentAttempt
    {
        return DB::transaction(function () use ($user, $scores, $globalIndex, $conditions) {
            $assessment = Assessment::firstOrCreate(['code' => 'external-form-b', 'version' => 1], [
                'kind' => 'external_followup',
                'title' => 'Instrumento externo · Forma B (control independiente)',
                'description' => 'Resultados de la Forma B de la evaluación externa, introducidos por el propietario al día 90.',
                'criteria' => ['scale' => '0–100 del instrumento externo', 'thresholds' => ['module' => self::MODULE_THRESHOLD, 'global' => self::GLOBAL_THRESHOLD],
                    'disclaimer' => 'No es CI, percentil ni diagnóstico. No se mezcla con las puntuaciones internas.'],
            ]);
            $attempt = AssessmentAttempt::create([
                'user_id' => $user->id, 'assessment_id' => $assessment->id, 'status' => 'completed',
                'conditions' => $conditions + ['global_index' => $globalIndex], 'started_at' => now(), 'completed_at' => now(),
            ]);
            foreach ($scores as $key => $score) {
                if (! isset(self::MODULES[$key]) || $score === null) {
                    continue;
                }
                $score = max(0, min(100, (float) $score));
                $section = $assessment->sections()->firstOrCreate(['title' => self::MODULES[$key]], [
                    'position' => array_search($key, array_keys(self::MODULES), true) + 1,
                ]);
                $attempt->results()->create([
                    'assessment_section_id' => $section->id, 'raw_score' => $score, 'max_score' => 100, 'normalized' => $score,
                    'details' => ['baseline_key' => $key],
                ]);
            }

            return $attempt;
        });
    }

    /** Form A vs Form B by module; only changes ≥ 25 points (≥ 10 in the global index) are interpretable. */
    public function formComparison(User $user): ?array
    {
        $formA = $user->assessmentAttempts()->whereHas('assessment', fn ($q) => $q->where('kind', 'external_baseline'))->with('results')->oldest('id')->first();
        $formB = $user->assessmentAttempts()->whereHas('assessment', fn ($q) => $q->where('kind', 'external_followup'))->with('results')->latest('id')->first();
        if (! $formA) {
            return null;
        }
        $a = $formA->results->groupBy(fn ($r) => $r->details['baseline_key'] ?? null)->map(fn ($g) => (float) $g->first()->normalized);
        $b = $formB?->results->keyBy(fn ($r) => $r->details['baseline_key'] ?? null)->map(fn ($r) => (float) $r->normalized) ?? collect();
        $rows = [];
        foreach (self::MODULES as $key => $label) {
            $before = $a->get($key);
            $after = $b->get($key);
            $delta = $before !== null && $after !== null ? round($after - $before, 1) : null;
            $rows[] = ['key' => $key, 'module' => $label, 'form_a' => $before, 'form_b' => $after, 'delta' => $delta,
                'meaningful' => $delta !== null && abs($delta) >= self::MODULE_THRESHOLD];
        }
        $globalA = $formA->conditions['global_index'] ?? null;
        $globalB = $formB?->conditions['global_index'] ?? null;

        return [
            'form_a_date' => $formA->conditions['date'] ?? $formA->completed_at?->toDateString(),
            'form_b_date' => $formB?->completed_at?->toDateString(),
            'rows' => $rows,
            'global' => ['form_a' => $globalA, 'form_b' => $globalB,
                'delta' => $globalA !== null && $globalB !== null ? round($globalB - $globalA, 1) : null,
                'meaningful' => $globalA !== null && $globalB !== null && abs($globalB - $globalA) >= self::GLOBAL_THRESHOLD],
            'note' => 'Solo se interpretan cambios de al menos '.self::MODULE_THRESHOLD.' puntos por módulo o '.self::GLOBAL_THRESHOLD.' en el índice global '
                .'(error típico del propio informe). Las puntuaciones bajas tienden a subir en una segunda medida (regresión a la media), aunque no haya aprendizaje.',
        ];
    }
}
