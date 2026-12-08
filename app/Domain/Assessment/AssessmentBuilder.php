<?php

namespace App\Domain\Assessment;

use App\Domain\Adaptive\SkillStateService;
use App\Models\Assessment;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkillState;
use App\Support\SeededRandom;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Personal assessment forms (docs/ASSESSMENT_STRATEGY.md), built once per user and period and never modified:
 * - weekly (§3): 3 focus + 2 retention + 1–2 transfer + 1 explanation, all unseen items;
 * - monthly day30/day60/day90 (§4): parallel forms A/B/C built from item FAMILIES — a later form reuses the
 *   families of the earlier ones with a different variant of the same difficulty, so the comparison is between
 *   equivalent (not identical) items. No form repeats an item of another form or of the practice.
 * There is no initial diagnostic: Form A of the external evaluation is the baseline (decision D1).
 */
class AssessmentBuilder
{
    public const MONTHLY = ['day30' => 'A', 'day60' => 'B', 'day90' => 'C'];

    public const PRIORITY = [
        'Lógica' => ['logical_reasoning'],
        'Matemáticas' => ['arithmetic', 'fractions_ratios', 'algebra', 'probability'],
        'Resolución de problemas y algoritmos' => ['problem_solving', 'algorithmic_thinking'],
        'Pensamiento crítico' => ['critical_thinking'],
    ];

    public const REST = ['working_memory', 'visual_memory', 'attention', 'spatial_2d', 'spatial_3d', 'abstract_reasoning', 'verbal_reasoning', 'code_reading'];

    public const FAR_TRANSFER_SKILLS = ['instruction_comprehension', 'information_interpretation', 'software_design', 'interdisciplinary'];

    /** Types the assessment runner can grade deterministically. */
    public const TYPES = ['single_choice', 'multiple_choice', 'true_false', 'numeric', 'text_answer', 'sequence_completion', 'matching', 'ordering',
        'memory_recall', 'reverse_sequence', 'pattern_recognition', 'code_tracing', 'debugging', 'reading_comprehension', 'grammar', 'vocabulary',
        'logic_grid', 'algorithm_design', 'pseudocode'];

    private array $used = [];

    private Collection $seen;

    public function __construct(private readonly SkillStateService $states) {}

    public static function weeklyCode(User $user, ?CarbonImmutable $now = null): string
    {
        $now ??= CarbonImmutable::now($user->timezone());

        return sprintf('weekly-u%d-%sw%02d', $user->id, $now->isoFormat('GGGG'), $now->isoWeek());
    }

    public static function monthlyCode(User $user, string $kind): string
    {
        return "{$kind}-u{$user->id}";
    }

    public function weekly(User $user): ?Assessment
    {
        $code = self::weeklyCode($user);
        if ($existing = Assessment::where('code', $code)->where('version', 1)->first()) {
            return $existing;
        }
        $this->prepare($user);
        $random = new SeededRandom($code);
        $states = $this->states->allStates($user)->keyBy('skill_id');

        // Focus: the skills practiced most in the last 7 days.
        $focusSkillIds = ExerciseAttempt::query()->join('exercises', 'exercises.id', '=', 'exercise_attempts.exercise_id')
            ->where('exercise_attempts.user_id', $user->id)->where('exercise_attempts.created_at', '>=', now()->subDays(7))
            ->groupBy('exercises.skill_id')->orderByRaw('COUNT(*) DESC')->limit(3)->pluck('exercises.skill_id');
        if ($focusSkillIds->isEmpty()) {
            $focusSkillIds = Skill::whereIn('code', ['logical_reasoning', 'arithmetic', 'problem_solving'])->pluck('id');
        }

        $sections = [];
        $sections['Foco de la semana'] = $focusSkillIds->map(fn ($id) => $this->pickForSkill($states->get($id), $random))->filter()->values()->all();
        $sections['Retención'] = $this->retentionItems($user, $random, 2, 14, 28);
        $sections['Transferencia'] = $this->transferItems($user, $focusSkillIds, $random, 2);
        $sections['Explicación'] = array_filter([$this->rubricItem($focusSkillIds, $random)]);

        return $this->persist($user, $code, 'weekly', 'Revisión semanal', 10,
            'Diez minutos: variantes nuevas de lo trabajado, retención, transferencia y una explicación breve. Es un indicador de tendencia, no una medida precisa.',
            $sections, ['form' => 'weekly', 'week' => $code]);
    }

    public function monthly(User $user, string $kind): ?Assessment
    {
        if (! isset(self::MONTHLY[$kind])) {
            throw new \InvalidArgumentException("Evaluación mensual desconocida: {$kind}");
        }
        $code = self::monthlyCode($user, $kind);
        if ($existing = Assessment::where('code', $code)->where('version', 1)->first()) {
            return $existing;
        }
        $this->prepare($user);
        $form = self::MONTHLY[$kind];
        $random = new SeededRandom($code);
        $states = $this->states->allStates($user)->keyBy(fn (UserSkillState $s) => $s->skill->code);
        $previous = $this->previousFamilies($user);

        $sections = [];
        foreach (self::PRIORITY as $title => $codes) {
            $sections[$title] = $this->familySection($codes, $states, $previous[$title] ?? [], 6, $random);
        }
        foreach (self::REST as $skillCode) {
            if ($states->has($skillCode)) {
                $sections[$states[$skillCode]->skill->name] = $this->familySection([$skillCode], $states, $previous[$states[$skillCode]->skill->name] ?? [], 3, $random);
            }
        }
        $sections['Retención'] = $this->retentionItems($user, $random, 6, 21, null);
        $sections['Transferencia lejana'] = $this->farTransfer($user, $random, 6);
        $sections['Explicación y diseño'] = array_values(array_filter([
            $this->rubricItem(Skill::whereIn('code', ['algorithmic_thinking', 'problem_solving', 'code_reading'])->pluck('id'), $random),
            $this->rubricItem(Skill::whereIn('code', ['critical_thinking', 'logical_reasoning', 'verbal_reasoning'])->pluck('id'), $random),
        ]));
        $titles = ['day30' => 'Evaluación del día 30 · Forma A', 'day60' => 'Evaluación del día 60 · Forma B', 'day90' => 'Evaluación del día 90 · Forma C'];

        return $this->persist($user, $code, $kind, $titles[$kind], 60,
            'Dos bloques de 30 minutos (puedes hacerlos en días seguidos). Forma paralela construida con las mismas familias de ítems que las anteriores, con datos distintos.',
            $sections, ['form' => $form, 'parallel_forms' => true, 'scoring_model' => 'logistic p = σ(θ − b)']);
    }

    private function prepare(User $user): void
    {
        $this->seen = ExerciseAttempt::where('user_id', $user->id)->pluck('exercise_id')->unique()->flip();
        $this->used = array_fill_keys(self::assessedExerciseIds($user), true);
    }

    /** @param array<string, list<Exercise>> $sections */
    private function persist(User $user, string $code, string $kind, string $title, int $minutes, string $description, array $sections, array $criteria): ?Assessment
    {
        $sections = array_filter($sections, fn ($items) => $items !== []);
        if ($sections === []) {
            return null;
        }

        return DB::transaction(function () use ($user, $code, $kind, $title, $minutes, $description, $sections, $criteria) {
            $assessment = Assessment::create([
                'user_id' => $user->id, 'code' => $code, 'version' => 1, 'kind' => $kind, 'status' => 'active', 'title' => $title, 'description' => $description,
                'criteria' => $criteria + [
                    'scoring' => 'Media de puntuaciones (0–1) por sección, de 0 a 100, y estimación θ ajustada por dificultad.',
                    'disclaimer' => 'Puntuación interna de habilidades entrenadas. No es CI, percentil ni diagnóstico.',
                ],
                'time_limit_minutes' => $minutes,
            ]);
            $position = 0;
            foreach ($sections as $sectionTitle => $exercises) {
                $skillIds = collect($exercises)->pluck('skill_id')->unique();
                $section = $assessment->sections()->create([
                    'skill_id' => $skillIds->count() === 1 ? $skillIds->first() : null, 'title' => $sectionTitle, 'position' => ++$position,
                ]);
                foreach (array_values($exercises) as $i => $exercise) {
                    $section->items()->create(['exercise_version_id' => $exercise->current_version_id, 'position' => $i + 1, 'weight' => 1]);
                }
            }

            return $assessment;
        });
    }

    /** Families used by the user's earlier monthly forms, by section title (to build parallel forms). */
    private function previousFamilies(User $user): array
    {
        return DB::table('assessment_items')
            ->join('assessment_sections', 'assessment_sections.id', '=', 'assessment_items.assessment_section_id')
            ->join('assessments', 'assessments.id', '=', 'assessment_sections.assessment_id')
            ->join('exercise_versions', 'exercise_versions.id', '=', 'assessment_items.exercise_version_id')
            ->join('exercises', 'exercises.id', '=', 'exercise_versions.exercise_id')
            ->where('assessments.user_id', $user->id)->whereIn('assessments.kind', array_keys(self::MONTHLY))
            ->orderBy('assessments.id')->orderBy('assessment_items.position')
            ->get(['assessment_sections.title', 'exercises.family_code', 'exercises.difficulty', 'exercises.skill_id'])
            ->groupBy('title')->map(fn ($rows) => $rows->unique('family_code')->values()->all())->all();
    }

    /** Same families (other variant, same difficulty) as earlier forms; new items for the rest. @return list<Exercise> */
    private function familySection(array $skillCodes, Collection $states, array $previous, int $count, SeededRandom $random): array
    {
        $picked = [];
        foreach ($previous as $row) {
            if (count($picked) >= $count || ! $row->family_code) {
                continue;
            }
            $variant = $this->first(Exercise::published()->where('family_code', $row->family_code)->where('difficulty', $row->difficulty), $random);
            if ($variant) {
                $picked[] = $variant;
            }
        }
        $codes = array_values(array_filter($skillCodes, fn ($c) => $states->has($c)));
        for ($i = 0; count($picked) < $count && $i < $count * 3 && $codes; $i++) {
            $state = $states[$codes[$i % count($codes)]];
            // Prefer items that belong to a family with other unseen variants, so later forms can be parallel.
            $choice = $this->pickForSkill($state, $random, preferFamilies: true);
            if ($choice) {
                $picked[] = $choice;
            }
        }

        return $picked;
    }

    private function pickForSkill(?UserSkillState $state, SeededRandom $random, bool $preferFamilies = false): ?Exercise
    {
        if (! $state) {
            return null;
        }
        $query = Exercise::published()->whereIn('topic_id', SkillStateService::availableTopicIds($state));
        $difficulty = $state->recommended_difficulty;
        foreach ([[$difficulty, $difficulty], [max(1, $difficulty - 1), $difficulty + 1], [1, 5]] as [$lo, $hi]) {
            $candidate = clone $query;
            $candidate->whereBetween('difficulty', [$lo, $hi]);
            if ($preferFamilies && ($withFamily = $this->first((clone $candidate)->whereNotNull('family_code'), $random))) {
                return $withFamily;
            }
            if ($choice = $this->first($candidate, $random)) {
                return $choice;
            }
        }

        return null;
    }

    /** Topics practiced between $minDays and $maxDays ago and not in the last 7 days. @return list<Exercise> */
    private function retentionItems(User $user, SeededRandom $random, int $count, int $minDays, ?int $maxDays): array
    {
        $recent = ExerciseAttempt::query()->join('exercises', 'exercises.id', '=', 'exercise_attempts.exercise_id')
            ->where('exercise_attempts.user_id', $user->id)->where('exercise_attempts.created_at', '>=', now()->subDays(7))
            ->pluck('exercises.topic_id')->unique();
        $topics = ExerciseAttempt::query()->join('exercises', 'exercises.id', '=', 'exercise_attempts.exercise_id')
            ->where('exercise_attempts.user_id', $user->id)
            ->where('exercise_attempts.created_at', '<=', now()->subDays($minDays))
            ->when($maxDays, fn ($q) => $q->where('exercise_attempts.created_at', '>=', now()->subDays($maxDays)))
            ->whereNotIn('exercises.topic_id', $recent)
            ->groupBy('exercises.topic_id')->orderByRaw('MAX(exercise_attempts.created_at)')->pluck('exercises.topic_id');

        $items = [];
        foreach ($topics as $topicId) {
            if (count($items) >= $count) {
                break;
            }
            if ($e = $this->first(Exercise::published()->where('topic_id', $topicId), $random)) {
                $items[] = $e;
            }
        }

        return $items;
    }

    /** Near transfer: the week's skills in a family or context not seen yet. @return list<Exercise> */
    private function transferItems(User $user, Collection $skillIds, SeededRandom $random, int $count): array
    {
        $seenFamilies = Exercise::whereIn('id', $this->seen->keys())->whereNotNull('family_code')->pluck('family_code')->unique();
        $items = [];
        foreach ($skillIds as $skillId) {
            if (count($items) >= $count) {
                break;
            }
            $query = Exercise::published()->where('skill_id', $skillId)->whereNotNull('family_code')->whereNotIn('family_code', $seenFamilies)
                ->where('difficulty', '<=', 3);
            if ($e = $this->first($query, $random)) {
                $items[] = $e;
            }
        }

        return $items;
    }

    /** Far transfer: untrained formats (topics the user has never practiced), low difficulty. @return list<Exercise> */
    private function farTransfer(User $user, SeededRandom $random, int $count): array
    {
        $practiced = Exercise::whereIn('id', $this->seen->keys())->pluck('topic_id')->unique();
        $items = [];
        $skills = Skill::whereIn('code', self::FAR_TRANSFER_SKILLS)->pluck('id')->all();
        for ($i = 0; count($items) < $count && $i < $count * 3; $i++) {
            $query = Exercise::published()->where('skill_id', $skills[$i % count($skills)] ?? 0)->whereNotIn('topic_id', $practiced)->where('difficulty', '<=', 2);
            if ($e = $this->first($query, $random)) {
                $items[] = $e;
            }
        }

        return $items;
    }

    /** An open item graded with a transparent rubric (explanation or design). */
    private function rubricItem(Collection $skillIds, SeededRandom $random): ?Exercise
    {
        $query = Exercise::published()->whereIn('skill_id', $skillIds)
            ->whereHas('currentVersion', fn ($q) => $q->whereNotNull('answer_key->rubric'));

        return $this->first($query, $random) ?? $this->first(Exercise::published()->whereHas('currentVersion', fn ($q) => $q->whereNotNull('answer_key->rubric')), $random);
    }

    /** First unused and unseen exercise of the query (seeded pick), marking it as used. */
    private function first($query, SeededRandom $random): ?Exercise
    {
        $pool = $query->whereIn('type', self::TYPES)->whereNotIn('id', array_keys($this->used))->orderBy('id')->get()
            ->reject(fn ($e) => $this->seen->has($e->id));
        if ($pool->isEmpty()) {
            return null;
        }
        $choice = $random->pick($pool->values()->all());
        $this->used[$choice->id] = true;

        return $choice;
    }

    /** Exercises already used in any of the user's assessments (no form repeats another). */
    public static function assessedExerciseIds(User $user): array
    {
        return DB::table('assessment_items')
            ->join('assessment_sections', 'assessment_sections.id', '=', 'assessment_items.assessment_section_id')
            ->join('assessments', 'assessments.id', '=', 'assessment_sections.assessment_id')
            ->join('exercise_versions', 'exercise_versions.id', '=', 'assessment_items.exercise_version_id')
            ->where(fn ($q) => $q->where('assessments.user_id', $user->id)->orWhereNull('assessments.user_id'))
            ->distinct()->pluck('exercise_versions.exercise_id')->all();
    }

    /**
     * Exercises reserved for milestone assessments (legacy diagnostic and day 30/60/90 forms): excluded from regular
     * practice so the comparisons stay meaningful. Weekly reviews are formative and are not reserved.
     */
    public static function reservedExerciseIds(): array
    {
        return DB::table('assessment_items')
            ->join('assessment_sections', 'assessment_sections.id', '=', 'assessment_items.assessment_section_id')
            ->join('assessments', 'assessments.id', '=', 'assessment_sections.assessment_id')
            ->join('exercise_versions', 'exercise_versions.id', '=', 'assessment_items.exercise_version_id')
            ->whereIn('assessments.kind', ['diagnostic', 'day30', 'day60', 'day90'])
            ->distinct()->pluck('exercise_versions.exercise_id')->all();
    }
}
