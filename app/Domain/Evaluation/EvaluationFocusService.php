<?php

namespace App\Domain\Evaluation;

use App\Models\AdaptiveDecision;
use App\Models\AssessmentAttempt;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Evaluation → training, without mixing results (docs/GENERAL_COGNITIVE_TRANSFER.md §4.1). A finished evaluation
 * produces at most one auditable "evaluation_focus" decision: the weakest modules (and clear drops) become a
 * temporary extra share of related skills in M3. Mastery, difficulty, levels and indicators are never touched,
 * and no exercise in the test's format is ever produced.
 */
class EvaluationFocusService
{
    public function fromEvaluation(User $user, AssessmentAttempt $attempt): ?AdaptiveDecision
    {
        if ($attempt->status !== 'completed') {
            return null;
        }
        $cfg = config('cognitive.evaluation.focus');
        $scores = $attempt->results()->get()
            ->mapWithKeys(fn ($r) => [$r->details['module_id'] ?? '' => $r->normalized === null ? null : (float) $r->normalized])
            ->filter(fn ($v, $k) => $v !== null && $k !== '' && ! empty(config("cognitive.evaluation.focus_map.{$k}")));
        if ($scores->isEmpty()) {
            return null;
        }
        $weak = $scores->filter(fn ($v) => $v < $cfg['weak_below'])->sort()->keys();
        $modules = ($weak->isNotEmpty() ? $weak : $scores->sort()->keys())->take((int) $cfg['max_modules'])->values()->all();
        $skills = collect($modules)->flatMap(fn ($m) => config("cognitive.evaluation.focus_map.{$m}"))->unique()->values()->all();
        $until = CarbonImmutable::now($user->timezone())->addDays((int) $cfg['days'])->toDateString();

        return AdaptiveDecision::create([
            'user_id' => $user->id,
            'decision_type' => 'evaluation_focus',
            'rule' => 'E1_evaluation_focus',
            'state_before' => null,
            'evidence' => ['attempt_uuid' => $attempt->uuid, 'scores' => $scores->only($modules)->all(),
                'reasons' => ['La Evaluación Cognitiva sugiere reforzar: '.collect($modules)->map(fn ($m) => EvaluationService::moduleLabel($m))->implode(', ')
                    .'. Solo aumenta su presencia en M3; no cambia dominio, dificultad ni niveles.']],
            'recommendation' => ['skills' => $skills, 'modules' => $modules, 'boost' => (float) $cfg['boost'], 'until' => $until],
            'state_after' => null,
            'algorithm_version' => config('adaptive.version'),
        ]);
    }

    /** Active focus suggestion: ['skills' => list<string>, 'boost' => float, 'until' => string] or null. */
    public function active(User $user): ?array
    {
        $decision = AdaptiveDecision::where('user_id', $user->id)->where('decision_type', 'evaluation_focus')->latest('id')->first();
        $today = CarbonImmutable::now($user->timezone())->toDateString();
        if (! $decision || ($decision->recommendation['until'] ?? '') < $today) {
            return null;
        }

        return $decision->recommendation;
    }
}
