<?php

namespace App\Http\Controllers\Learning;

use App\Domain\Adaptive\LearningProgressService;
use App\Domain\LearningPlan\GoalTracker;
use App\Domain\LearningPlan\ProgramBuilder;
use App\Http\Controllers\Controller;
use App\Models\ProgramDay;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProgramController extends Controller
{
    public function __construct(private readonly ProgramBuilder $builder) {}

    public function show(Request $request, LearningProgressService $progress, GoalTracker $goals): Response
    {
        $user = $request->user();
        $program = $user->activeProgram();
        if ($program) {
            $goals->refresh($user);
        }
        $version = $program?->currentVersion;
        $sessionDays = $version ? $version->days()->whereHas('sessions', fn ($q) => $q->where('status', 'completed'))->pluck('id')->flip() : collect();

        return Inertia::render('program/Show', [
            'program' => $progress->program($user, $program),
            'days' => $version ? $version->days()->orderBy('day_number')->get()->map(fn (ProgramDay $d) => [
                'id' => $d->id, 'day_number' => $d->day_number, 'date' => $d->scheduled_on->toDateString(), 'phase' => $d->phase,
                'day_type' => $d->day_type, 'status' => $d->status, 'planned_minutes' => $d->planned_minutes,
                'rescheduled_to' => $d->rescheduled_to?->toDateString(), 'focus' => $d->focus, 'has_session' => $sessionDays->has($d->id),
            ]) : [],
            'phases' => config('cognitive.program.phases'),
            'goals' => $program ? $program->goals()->with('skill:id,name')->orderBy('scope')->orderBy('week_number')->get()
                ->map(fn ($g) => ['id' => $g->id, 'scope' => $g->scope, 'week_number' => $g->week_number, 'title' => $g->title,
                    'metric' => $g->metric, 'target' => $g->target_value, 'current' => $g->current_value, 'status' => $g->status,
                    'due_on' => $g->due_on?->toDateString(), 'skill' => $g->skill?->name]) : [],
            'versions' => $program ? $program->versions()->get(['id', 'version', 'reason', 'effective_from_day', 'created_at'])
                ->map(fn ($v) => ['version' => $v->version, 'reason' => $v->reason, 'from_day' => $v->effective_from_day, 'created_at' => $v->created_at?->toIso8601String()]) : [],
            'today' => CarbonImmutable::now($user->timezone())->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['starts_on' => ['nullable', 'date', 'after_or_equal:today', 'before:+31 days']]);
        $user = $request->user();
        $start = isset($data['starts_on']) ? CarbonImmutable::parse($data['starts_on'], $user->timezone()) : null;
        $this->builder->create($user, $start);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Programa de 90 días creado.']);

        return to_route('program.show');
    }

    public function rebuild(Request $request): RedirectResponse
    {
        $program = $request->user()->activeProgram() ?? abort(404);
        $this->builder->rebuild($program, 'Actualización de días de entrenamiento y duración diaria');
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Calendario actualizado desde hoy. Los días pasados se conservan.']);

        return to_route('program.show');
    }

    public function reschedule(Request $request, int $day): RedirectResponse
    {
        $data = $request->validate(['date' => ['required', 'date']]);
        $program = $request->user()->activeProgram() ?? abort(404);
        $model = $program->currentVersion->days()->whereKey($day)->firstOrFail();
        $this->builder->reschedule($program, $model, CarbonImmutable::parse($data['date'], $request->user()->timezone()));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Día reprogramado.']);

        return back();
    }
}
