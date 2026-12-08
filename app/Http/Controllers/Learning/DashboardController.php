<?php

namespace App\Http\Controllers\Learning;

use App\Domain\Adaptive\ErrorPatternAnalyzer;
use App\Domain\Adaptive\LearningProgressService;
use App\Domain\Assessment\AssessmentService;
use App\Domain\Training\SessionService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, LearningProgressService $progress, SessionService $sessions, ErrorPatternAnalyzer $errors, AssessmentService $assessments): Response
    {
        $user = $request->user();
        $skills = collect($progress->skills($user));
        $open = $sessions->openSession($user);
        $weekly = collect($assessments->available($user))->firstWhere('code', 'weekly');

        return Inertia::render('Dashboard', [
            'program' => $progress->program($user),
            'overview' => $progress->overview($user),
            'openSession' => $open ? ['uuid' => $open->uuid, 'planned_minutes' => $open->planned_minutes] : null,
            'weakest' => $skills->sortBy('mastery')->take(3)->values(),
            'strongest' => $skills->where('evidence', '>', 0)->sortByDesc('mastery')->take(3)->values(),
            'activity' => $progress->activitySeries($user, 14),
            'errors' => array_slice($errors->topPatterns($user, null, 30, 3), 0, 3),
            'weeklyCheck' => [
                'due' => now($user->timezone())->dayOfWeekIso >= (int) config('cognitive.weekly_check_weekday'),
                'done' => (bool) ($weekly['completed'] ?? 0),
            ],
            'helpIndex' => $progress->helpIndex($user),
            'calibrating' => $sessions->calibrating($user),
            'recentDecisions' => $user->adaptiveDecisions()->with('skill:id,name')->whereIn('decision_type', ['difficulty', 'level'])
                ->whereIn('rule', ['A1_recover', 'A2_step_down', 'A5_advance_difficulty', 'A6_advance_level', 'C0_calibration_staircase'])->latest('id')->limit(3)->get()
                ->map(fn ($d) => ['skill' => $d->skill?->name, 'rule' => $d->rule, 'reasons' => $d->evidence['reasons'] ?? [],
                    'difficulty' => $d->recommendation['difficulty'] ?? null, 'level' => $d->recommendation['level'] ?? null, 'created_at' => $d->created_at?->toIso8601String()]),
        ]);
    }
}
