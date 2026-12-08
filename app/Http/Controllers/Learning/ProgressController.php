<?php

namespace App\Http\Controllers\Learning;

use App\Domain\Adaptive\ErrorPatternAnalyzer;
use App\Domain\Adaptive\LearningProgressService;
use App\Domain\Adaptive\Level4Access;
use App\Http\Controllers\Controller;
use App\Models\AdaptiveDecision;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProgressController extends Controller
{
    public function index(Request $request, LearningProgressService $progress, ErrorPatternAnalyzer $errors): Response
    {
        $user = $request->user();
        $days = (int) ($request->validate(['days' => ['nullable', 'in:7,30,90']])['days'] ?? 30);

        return Inertia::render('progress/Index', [
            'days' => $days,
            'skills' => $progress->skills($user),
            'overview' => $progress->overview($user),
            'program' => $progress->program($user),
            'activity' => $progress->activitySeries($user, $days),
            'mastery' => $progress->masteryHistory($user, null, $days),
            'errors' => $errors->topPatterns($user, null, $days, 8),
            'errorProfile' => $progress->errorProfile($user, $days),
            'helpIndex' => $progress->helpIndex($user),
            'levelMap' => $progress->levelMap($user),
            'level4' => collect(app(Level4Access::class)->areas($user))->map(fn ($a) => collect($a)->only(['topic', 'label', 'open', 'missing']))->values(),
            'assessments' => $user->assessmentAttempts()->where('status', 'completed')->with(['assessment:id,title,kind', 'results'])
                ->latest('completed_at')->limit(10)->get()->map(fn ($a) => [
                    'uuid' => $a->uuid, 'title' => $a->assessment->title, 'kind' => $a->assessment->kind,
                    'completed_at' => $a->completed_at?->toIso8601String(),
                    'overall' => $a->results->count() ? round((float) $a->results->avg('normalized'), 1) : null,
                ]),
        ]);
    }

    public function decisions(Request $request): Response
    {
        $decisions = $request->user()->adaptiveDecisions()->with('skill:id,name')
            ->when($request->boolean('changes'), fn ($q) => $q->where(fn ($w) => $w->whereIn('rule', ['R1_advance', 'R2_step_down', 'A1_recover', 'A2_step_down', 'A5_advance_difficulty', 'A6_advance_level', 'C0_calibration_staircase', 'C1_calibration_done'])->orWhere('decision_type', 'band')))
            ->latest('id')->paginate(25)->withQueryString()
            ->through(fn (AdaptiveDecision $d) => [
                'id' => $d->id, 'skill' => $d->skill?->name, 'type' => $d->decision_type, 'rule' => $d->rule,
                'reasons' => $d->evidence['reasons'] ?? [], 'before' => $d->state_before, 'after' => $d->state_after,
                'recommendation' => $d->recommendation, 'algorithm_version' => $d->algorithm_version,
                'evidence' => $d->algorithm_version === 'adaptive-v1'
                    ? collect($d->evidence)->only(['mastery', 'prior', 'evidence', 'accuracyRecent', 'hintRate', 'atLevel', 'sessionsAtLevel', 'transferCorrect'])
                    : collect([
                        'l80' => $d->evidence['i1']['l80'] ?? null, 'precision' => $d->evidence['i1']['mean'] ?? null, 'evidence' => $d->evidence['i1']['n'] ?? ($d->evidence['evidence_count'] ?? null),
                        'consistency' => $d->evidence['i2']['value'] ?? null, 'autonomy' => $d->evidence['i5']['value'] ?? null,
                        'retention' => $d->evidence['i6']['value'] ?? null, 'transfer' => $d->evidence['i7']['value'] ?? null,
                    ])->filter(fn ($v) => $v !== null),
                'created_at' => $d->created_at?->toIso8601String(),
            ]);

        return Inertia::render('progress/Decisions', ['decisions' => $decisions, 'onlyChanges' => $request->boolean('changes')]);
    }
}
