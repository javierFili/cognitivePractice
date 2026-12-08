<?php

namespace App\Domain\Adaptive;

use App\Models\ErrorTaxonomyEntry;
use App\Models\Exercise;
use App\Models\ExerciseVersion;
use App\Models\User;
use App\Models\UserTopicState;

/**
 * Error classification (ADAPTIVE_ENGINE_SPEC.md §3) from two automatic sources:
 * 1. content: the chosen option's error_category, else the taxonomy entry of its mistake_tag, else the
 *    category of the evaluator's generic tag;
 * 2. behaviour: an incorrect answer in < 25 % of the estimated time (haste), or a failure on a mastered
 *    topic in < 40 % of the time (attention).
 * Content prevails; behaviour fills the gap and is always kept as a second signal. The self-classification
 * from the M3 reflection is stored separately (attempt_feedback kind=self_classification).
 */
class ErrorClassifier
{
    /** Categories of the evaluators' generic tags. */
    public const GENERIC = [
        'numeric_wrong' => 'procedural', 'sign_error' => 'procedural', 'percent_scale_error' => 'conceptual',
        'order_of_magnitude_error' => 'procedural', 'sequence_rule_misread' => 'reasoning', 'mismatched_pair' => 'reasoning',
        'wrong_order' => 'procedural', 'constraint_violated' => 'reasoning', 'recall_error' => 'memory',
        'reverse_order_error' => 'memory', 'trace_error' => 'procedural', 'bug_not_located' => 'reasoning',
        'wrong_fix' => 'conceptual', 'code_blank_wrong' => 'conceptual', 'grammar_form_wrong' => 'conceptual',
        'reading_detail_missed' => 'attention', 'rubric_incomplete' => 'incomplete', 'judged_true_as_false' => 'reasoning',
        'judged_false_as_true' => 'reasoning', 'missing_choice' => 'incomplete',
    ];

    /** @return array{category: ?string, source: ?string, content: ?string, behavior: ?string} */
    public function classify(User $user, Exercise $exercise, ExerciseVersion $version, ?bool $isCorrect, ?string $mistakeTag, ?int $responseMs): array
    {
        if ($isCorrect !== false) {
            return ['category' => null, 'source' => null, 'content' => null, 'behavior' => null];
        }

        $content = $this->fromContent($version, $mistakeTag);
        $behavior = $this->fromBehavior($user, $exercise, $responseMs);

        return match (true) {
            $content !== null => ['category' => $content, 'source' => 'content', 'content' => $content, 'behavior' => $behavior],
            $behavior !== null => ['category' => $behavior, 'source' => 'behavior', 'content' => null, 'behavior' => $behavior],
            default => ['category' => 'unknown', 'source' => 'default', 'content' => null, 'behavior' => null],
        };
    }

    public function fromContent(ExerciseVersion $version, ?string $mistakeTag): ?string
    {
        if ($mistakeTag === null) {
            return null;
        }
        $option = $version->relationLoaded('options')
            ? $version->options->firstWhere('mistake_tag', $mistakeTag)
            : $version->options()->where('mistake_tag', $mistakeTag)->first();
        if ($option?->error_category) {
            return $option->error_category;
        }

        return ErrorTaxonomyEntry::where('mistake_tag', $mistakeTag)->value('category') ?? self::GENERIC[$mistakeTag] ?? null;
    }

    public function fromBehavior(User $user, Exercise $exercise, ?int $responseMs): ?string
    {
        if ($responseMs === null || $exercise->estimated_seconds <= 0) {
            return null;
        }
        $ratio = $responseMs / 1000 / $exercise->estimated_seconds;
        if ($ratio < (float) config('adaptive.haste_ratio')) {
            return 'haste';
        }
        if ($ratio < (float) config('adaptive.attention_ratio')
            && UserTopicState::where('user_id', $user->id)->where('topic_id', $exercise->topic_id)->value('state') === 'mastered') {
            return 'attention';
        }

        return null;
    }
}
