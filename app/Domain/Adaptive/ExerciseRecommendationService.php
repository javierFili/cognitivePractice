<?php

namespace App\Domain\Adaptive;

use App\Domain\Assessment\AssessmentBuilder;
use App\Domain\Evaluation\EvaluationFocusService;
use App\Models\ErrorTaxonomyEntry;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\Lesson;
use App\Models\LessonView;
use App\Models\ReviewSchedule;
use App\Models\Topic;
use App\Models\User;
use App\Models\UserSkillState;
use App\Models\UserTopicState;
use App\Support\SeededRandom;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Builds the exercise queue of a session (adaptive-v2). Deterministic for a given seed and database state.
 * Each entry carries why it was chosen and how it is presented:
 * - M1 recall: verification reviews (7/21/45 days), due SM-2 reviews, then retention probes; ≤ 3 per session.
 * - M2 focus: one topic; lesson card on first contact, guided items first, then independent ones; one item asks
 *   for a one-sentence explanation; during weeks 1–2 one item calibrates an under-sampled skill; rule A3 inserts
 *   an item targeted at the dominant error category.
 * - M3 complement: mixed practice of the weekday's group (+ Cognitive Evaluation focus) and ≤ 1 transfer probe.
 * - Level 4 (v1.2): integration block interleaving the open areas, in 30-minute sessions.
 *
 * @phpstan-type Entry array{block: string, exercise: Exercise, reason: string, item_mode: string, lesson_id: ?int, ask_explanation: bool}
 */
class ExerciseRecommendationService
{
    private Collection $states;

    private Collection $topicStates;

    private Collection $recent;

    private Collection $seen;

    private Collection $seenFamilies;

    private array $used = [];

    private SeededRandom $random;

    /** Pending transfer probes due today (at most one is used per session). */
    private Collection $probes;

    /** Skill codes suggested by the latest Cognitive Evaluation (only raise their presence in M3). */
    private array $focusSkills = [];

    private float $focusBoost = 0.0;

    public function __construct(
        private readonly SkillStateService $skillStates,
        private readonly TransferProbeService $probeService,
        private readonly EvaluationFocusService $evaluationFocus,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $blocks  from SessionComposer (reflection excluded)
     * @return list<array<string, mixed>>
     */
    public function buildQueue(User $user, array $blocks, string $seed, bool $calibrating = false): array
    {
        $this->random = new SeededRandom($seed);
        $this->states = $this->skillStates->allStates($user)->keyBy(fn (UserSkillState $s) => $s->skill->code);
        $this->topicStates = UserTopicState::where('user_id', $user->id)->get()->keyBy('topic_id');
        $this->recent = ExerciseAttempt::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays((int) config('adaptive.recent_exclusion_days')))
            ->pluck('exercise_id')->unique()->flip();
        $this->seen = ExerciseAttempt::where('user_id', $user->id)->pluck('exercise_id')->unique()->flip();
        $this->seenFamilies = Exercise::whereIn('id', $this->seen->keys())->whereNotNull('family_code')->pluck('family_code')->unique()->flip();
        $this->used = array_fill_keys(AssessmentBuilder::reservedExerciseIds(), true);
        $totalMinutes = array_sum(array_column($blocks, 'minutes'));
        $this->probes = $totalMinutes > 5 ? $this->probeService->due($user) : collect();
        $focus = $this->evaluationFocus->active($user);
        $this->focusSkills = array_values(array_filter($focus['skills'] ?? [], fn ($c) => $this->states->has($c)));
        $this->focusBoost = (float) ($focus['boost'] ?? 0);

        $queue = [];
        foreach ($blocks as $block) {
            $entries = match ($block['block']) {
                'recall' => $this->recall($user, $block),
                'focus' => ($block['mixed'] ?? false) ? $this->mixed($block) : $this->focus($user, $block, $calibrating),
                'integration' => $this->integration($user, $block),
                default => $this->complement($block),
            };
            foreach ($entries as $entry) {
                $this->used[$entry['exercise']->id] = true;
                $queue[] = $entry + ['block' => $block['block']];
            }
        }

        return $queue;
    }

    /** M1: verification reviews first, then due SM-2 reviews, then retention probes; fallback: weakest skills. */
    private function recall(User $user, array $block): array
    {
        $today = CarbonImmutable::now($user->timezone())->toDateString();
        $count = $this->count($block['minutes'], null);
        $maxReviews = min($count, (int) config('adaptive.review.max_per_session'));
        $entries = [];

        $topics = collect();
        foreach ($this->topicStates->filter(fn ($t) => $t->verification_due_on && $t->verification_due_on->toDateString() <= $today)
            ->sortBy(fn ($t) => $t->verification_due_on->toDateString()) as $t) {
            $topics->push(['topic_id' => $t->topic_id, 'skill_id' => $t->skill_id, 'reason' => 'verification']);
        }
        foreach (ReviewSchedule::where('user_id', $user->id)->where('status', 'pending')->where('due_on', '<=', $today)->orderBy('due_on')->get() as $r) {
            $topics->push(['topic_id' => $r->topic_id, 'skill_id' => $r->skill_id, 'reason' => 'review']);
        }
        // Retention probes: practiced topics not seen for ≥ 7 days whose retention indicator is still invalid.
        $cutoff = now()->subDays((int) config('adaptive.retention_min_days'));
        foreach ($this->topicStates->filter(fn ($t) => $t->last_practiced_at && $t->last_practiced_at->lt($cutoff) && ! ($t->indicators['i6']['valid'] ?? false))
            ->sortBy('last_practiced_at') as $t) {
            $topics->push(['topic_id' => $t->topic_id, 'skill_id' => $t->skill_id, 'reason' => 'retention']);
        }

        foreach ($topics->unique('topic_id') as $t) {
            if (count($entries) >= $maxReviews) {
                break;
            }
            $state = $this->states->firstWhere('skill_id', $t['skill_id']);
            if ($exercise = $this->pick(Exercise::published()->where('topic_id', $t['topic_id']), $state, preferNewFamily: true)) {
                $entries[] = $this->entry($exercise, $t['reason']);
            }
        }

        // Nothing due: keep M1 useful with independent practice of the weakest skills.
        if ($entries === []) {
            $weak = $this->states->filter(fn ($s) => $s->evidence_count > 0)->sortBy(fn ($s) => [(float) $s->mastery, $s->skill->code])->take(3)->keys()->all();
            if ($weak === []) {
                $weak = ['logical_reasoning', 'arithmetic', 'problem_solving'];
            }

            return $this->mixed(['skills' => $weak, 'minutes' => $block['minutes']], 'recall_practice');
        }

        return $entries;
    }

    /** M2: one skill, one topic, lesson → guided → independent (+ calibration and targeted error). */
    private function focus(User $user, array $block, bool $calibrating): array
    {
        $skillCodes = array_values(array_filter($block['skills'], fn ($c) => $this->states->has($c)));
        if ($skillCodes === []) {
            return [];
        }
        // Weakest skill of the group, recover/targeted first.
        $state = collect($skillCodes)->map(fn ($c) => $this->states[$c])
            ->sortBy(fn ($s) => [$s->state === 'recover' ? 0 : 1, (float) ($s->indicators['i1']['l80'] ?? $s->mastery), $s->skill->code])
            ->first(fn ($s) => Exercise::published()->whereIn('topic_id', SkillStateService::availableTopicIds($s))->exists());
        if (! $state) {
            return $this->mixed($block);
        }

        $topic = $this->focusTopic($state);
        $topicState = $this->topicStates->get($topic->id);
        $count = $this->count($block['minutes'], $topic->id);
        $guided = match ($topicState?->state ?? 'no_evidence') {
            'no_evidence', 'learning', 'recover' => 2,
            'developing' => 1,
            default => 0,
        };
        if ($state->level === 1 && $topicState === null) {
            $guided = min($guided, max(1, $count - 2));
        }
        $lesson = Lesson::where('topic_id', $topic->id)->first();
        $showLesson = $lesson && (! LessonView::where('user_id', $user->id)->where('lesson_id', $lesson->id)->exists()
            || in_array($topicState?->state, ['recover', 'learning'], true) && $guided > 0);

        $entries = [];
        for ($i = 0; $i < $count; $i++) {
            $mode = $i < $guided ? 'guided' : 'independent';
            $query = Exercise::published()->where('topic_id', $topic->id);
            if ($mode === 'guided') {
                $query->where('difficulty', '<=', max(1, $state->recommended_difficulty));
            }
            // A8: formats not yet transferred first (any topic of the skill), then the focus topic as usual.
            $exercise = ($mode === 'independent' && ($state->indicators['vary_format'] ?? false)
                    ? $this->pick(Exercise::published()->whereIn('topic_id', SkillStateService::availableTopicIds($state))
                        ->whereNotNull('format')->whereNotIn('format', $this->knownFormats($state)), $state, preferNewFamily: true)
                    : null)
                ?? $this->pick($query, $state, preferNewFamily: (bool) $state->memorization_flag)
                // Topic exhausted: continue with other available topics of the skill.
                ?? $this->pick(Exercise::published()->whereIn('topic_id', SkillStateService::availableTopicIds($state)), $state, preferNewFamily: (bool) $state->memorization_flag);
            if (! $exercise) {
                break;
            }
            $reason = $topicState === null ? 'new_topic' : 'focus_topic';
            if ($mode === 'independent' && ($state->indicators['vary_format'] ?? false) && $exercise->format && ! in_array($exercise->format, $this->knownFormats($state), true)) {
                $reason = 'vary_format';
            }
            $entries[] = $this->entry($exercise, $reason, $mode, lessonId: $i === 0 && $showLesson ? $lesson->id : null);
            $this->used[$exercise->id] = true;
        }

        // A3: one item aimed at the dominant error category of the skill.
        if (($category = $state->indicators['targeted_category'] ?? null) && count($entries) >= 3) {
            if ($targeted = $this->targeted($state, $category)) {
                $entries[count($entries) - 2] = $this->entry($targeted, 'targeted_error');
                $this->used[$targeted->id] = true;
            }
        }

        // Integrated calibration (weeks 1–2): one independent item for an under-sampled skill.
        if ($calibrating && count($entries) >= 3 && ($calibration = $this->calibrationItem())) {
            $entries[count($entries) - 1] = $calibration;
        }

        // One "explain in a sentence" per focus block: the last independent item.
        for ($k = count($entries) - 1; $k >= 0; $k--) {
            if ($entries[$k]['item_mode'] === 'independent') {
                $entries[$k]['ask_explanation'] = true;
                break;
            }
        }

        return $entries;
    }

    /** Topic of the focus: recover, then learning/developing (lowest mastery), then new topics in order, then the rest. */
    private function focusTopic(UserSkillState $state)
    {
        $topics = Topic::whereIn('id', SkillStateService::availableTopicIds($state))
            ->whereHas('exercises', fn ($q) => $q->where('status', 'published'))->orderBy('phase')->orderBy('sort')->orderBy('id')->get();
        $rank = ['recover' => 0, 'learning' => 1, 'developing' => 1, 'no_evidence' => 2, 'provisional' => 3, 'mastered' => 4];

        return $topics->sortBy(function ($t) use ($rank) {
            $ts = $this->topicStates->get($t->id);

            return [$ts ? $rank[$ts->state] ?? 2 : 2, $ts ? (float) $ts->mastery : 0, $t->phase, $t->sort, $t->id];
        })->first();
    }

    /** Mixed practice across the block's skills, rotating so that no skill monopolizes the block. */
    private function mixed(array $block, string $reason = 'complement', bool $evaluationFocus = false): array
    {
        $codes = collect($block['skills'])->filter(fn ($c) => $this->states->has($c))
            ->sortBy(fn ($c) => [(float) ($this->states[$c]->indicators['i1']['l80'] ?? $this->states[$c]->mastery), $c])->values();
        if ($codes->isEmpty()) {
            return [];
        }
        $count = $this->count($block['minutes'], null, $codes->all());
        $entries = [];
        for ($i = 0; $i < $count; $i++) {
            $ordered = $codes->slice($i % $codes->count())->merge($codes->take($i % $codes->count()));
            $itemReason = $reason;
            // Cognitive Evaluation focus (E1): sometimes a suggested skill goes first. Mastery is never touched.
            if ($evaluationFocus && $this->focusSkills !== [] && $this->random->float() < $this->focusBoost) {
                $focusCodes = collect($this->focusSkills);
                $ordered = $focusCodes->slice($i % $focusCodes->count())->merge($focusCodes->take($i % $focusCodes->count()))->merge($ordered)->unique()->values();
                $itemReason = 'evaluation_focus';
            }
            $choice = null;
            foreach ($ordered as $code) {
                $state = $this->states[$code];
                if ($choice = $this->pick(Exercise::published()->whereIn('topic_id', SkillStateService::availableTopicIds($state)), $state, preferNewFamily: (bool) $state->memorization_flag)) {
                    break;
                }
            }
            if (! $choice) {
                break;
            }
            $entries[] = $this->entry($choice, $itemReason === 'evaluation_focus' && ! in_array($choice->skill?->code, $this->focusSkills, true) ? $reason : $itemReason);
            $this->used[$choice->id] = true;
        }

        return $entries;
    }

    /** M3: mixed practice (+ evaluation focus) and at most one due transfer probe, as the last item. */
    private function complement(array $block): array
    {
        $entries = $this->mixed($block, 'complement', evaluationFocus: true);
        foreach ($this->probes as $probe) {
            $state = $this->states->firstWhere('skill_id', $probe->skill_id);
            if (! $state) {
                continue;
            }
            $exercise = $this->pick(Exercise::published()->whereIn('topic_id', SkillStateService::availableTopicIds($state))
                ->where('format', $probe->target_format), $state, preferNewFamily: true);
            if ($exercise) {
                $entry = $this->entry($exercise, 'transfer_probe', 'probe');
                $entries === [] ? $entries[] = $entry : $entries[count($entries) - 1] = $entry;
                $this->probes = collect(); // one per session

                break;
            }
        }

        return $entries;
    }

    /**
     * Level 4 block: interleaves the open areas (one exercise per area in turn). Difficulty inside the level starts
     * at 1 and rises with the success on Level 4 exercises of the area (first attempts).
     */
    private function integration(User $user, array $block): array
    {
        $topicIds = collect($block['topics'] ?? []);
        if ($topicIds->isEmpty()) {
            return [];
        }
        $count = max(1, min(4, intdiv($block['minutes'] * 60, max(60, (int) (Exercise::published()->whereIn('topic_id', $topicIds)->avg('estimated_seconds') ?: 180)))));
        $topics = Topic::whereIn('id', $topicIds)->orderBy('sort')->orderBy('id')->get();
        $entries = [];
        for ($i = 0; $i < $count * $topics->count() && count($entries) < $count; $i++) {
            $topic = $topics[$i % $topics->count()];
            $state = $this->states->firstWhere('skill_id', $topic->skill_id);
            $exercise = $this->pick(Exercise::published()->where('topic_id', $topic->id), $state, preferNewFamily: true,
                target: $this->level4Difficulty($user, $topic->id));
            if ($exercise) {
                $entries[] = $this->entry($exercise, 'level4');
                $this->used[$exercise->id] = true;
            }
        }

        return $entries;
    }

    private function level4Difficulty(User $user, int $topicId): int
    {
        $scores = ExerciseAttempt::where('user_id', $user->id)->where('evaluation_status', 'graded')
            ->whereHas('exercise', fn ($q) => $q->where('topic_id', $topicId))->latest('id')->limit(12)->pluck('score');
        if ($scores->count() < 3) {
            return 1;
        }
        $correct = $scores->filter(fn ($s) => $s >= 0.8)->count();

        return max(1, min(5, 1 + intdiv($correct, 3)));
    }

    /** Formats of the skill already answered well at the first attempt in another context, plus the main one. */
    private function knownFormats(UserSkillState $state): array
    {
        $t = $state->indicators['transfer'] ?? [];

        return array_values(array_filter(array_merge([$t['main_format'] ?? null], $t['formats_transferred'] ?? [])));
    }

    private function calibrationItem(): ?array
    {
        $max = (int) config('adaptive.calibration.max_items');
        $min = (int) config('adaptive.calibration.min_independent');
        $candidates = $this->states->filter(fn ($s) => $s->calibrated_at === null
            && ($s->indicators['independent'] ?? 0) < $min
            && (($s->indicators['calibration']['items'] ?? 0) < $max))
            ->sortBy(fn ($s) => [$s->indicators['independent'] ?? 0, $s->skill->sort, $s->skill->id]);

        foreach ($candidates as $state) {
            $query = Exercise::published()->whereIn('topic_id', SkillStateService::availableTopicIds($state));
            if ($exercise = $this->pick($query, $state, exactTarget: true)) {
                $this->used[$exercise->id] = true;

                return $this->entry($exercise, 'calibration', 'calibration');
            }
        }

        return null;
    }

    private function targeted(UserSkillState $state, string $category): ?Exercise
    {
        $tags = ErrorTaxonomyEntry::where('category', $category)->pluck('mistake_tag');
        $query = Exercise::published()->whereIn('topic_id', SkillStateService::availableTopicIds($state))
            ->whereHas('currentVersion.options', fn ($q) => $q->where('is_correct', false)
                ->where(fn ($q) => $q->where('error_category', $category)->orWhereIn('mistake_tag', $tags)));

        return $this->pick($query, $state);
    }

    private function entry(Exercise $exercise, string $reason, string $mode = 'independent', ?int $lessonId = null): array
    {
        return ['exercise' => $exercise, 'reason' => $reason, 'item_mode' => $mode, 'lesson_id' => $lessonId, 'ask_explanation' => false];
    }

    private function count(int $minutes, ?int $topicId, array $skillCodes = []): int
    {
        if ($minutes <= 0) {
            return 0;
        }
        $query = Exercise::published();
        if ($topicId) {
            $query->where('topic_id', $topicId);
        } elseif ($skillCodes) {
            $query->whereIn('skill_id', $this->states->only($skillCodes)->pluck('skill_id'));
        }
        $avg = (int) ($query->avg('estimated_seconds') ?: 75);

        return max(1, min(8, intdiv($minutes * 60, max(30, $avg))));
    }

    /** Unused, not recent, unseen (and of a new family when asked), closest to the target difficulty. */
    private function pick($query, ?UserSkillState $state, bool $preferNewFamily = false, bool $exactTarget = false, ?int $target = null): ?Exercise
    {
        $pool = $query->whereNotIn('id', array_keys($this->used))->with(['topic', 'skill'])->orderBy('id')->get();
        if ($pool->isEmpty()) {
            return null;
        }
        $target ??= $exactTarget ? ($state?->recommended_difficulty ?? 1) : $this->targetDifficulty($state);
        $fresh = $pool->reject(fn ($e) => $this->recent->has($e->id));
        $candidates = $fresh->isNotEmpty() ? $fresh : $pool;
        $unseen = $candidates->reject(fn ($e) => $this->seen->has($e->id));
        if ($unseen->isNotEmpty()) {
            $candidates = $unseen;
        }
        if ($preferNewFamily) {
            $newFamily = $candidates->reject(fn ($e) => $e->family_code && $this->seenFamilies->has($e->family_code));
            if ($newFamily->isNotEmpty()) {
                $candidates = $newFamily;
            }
        }
        $best = $candidates->groupBy(fn ($e) => abs($e->difficulty - $target))->sortKeys()->first();

        return $this->random->pick($best->values()->all());
    }

    /** 70 % at the recommended difficulty, 20 % one below, 10 % one above (only when provisional or mastered). */
    private function targetDifficulty(?UserSkillState $state): int
    {
        $base = $state?->recommended_difficulty ?? 1;
        $mix = config('adaptive.difficulty_mix');
        $roll = $this->random->float();
        $canGoUp = in_array($state?->state, ['provisional', 'mastered'], true);

        return match (true) {
            $roll < $mix['at'] => $base,
            $roll < $mix['at'] + $mix['below'] => max(1, $base - 1),
            default => $canGoUp ? min(5, $base + 1) : $base,
        };
    }
}
