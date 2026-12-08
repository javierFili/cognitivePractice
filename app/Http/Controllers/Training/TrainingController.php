<?php

namespace App\Http\Controllers\Training;

use App\Domain\Adaptive\LearningProgressService;
use App\Domain\Training\SessionComposer;
use App\Domain\Training\SessionService;
use App\Http\Controllers\Controller;
use App\Models\DailySession;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TrainingController extends Controller
{
    public function __construct(private readonly SessionService $sessions) {}

    public function index(Request $request, SessionComposer $composer, LearningProgressService $progress): Response
    {
        $user = $request->user();
        $open = $this->sessions->openSession($user);
        $weekday = CarbonImmutable::now($user->timezone())->dayOfWeekIso;

        return Inertia::render('training/Index', [
            'openSession' => $open ? [
                'uuid' => $open->uuid, 'kind' => $open->kind, 'planned_minutes' => $open->planned_minutes,
                'started_at' => $open->started_at->toIso8601String(),
                'answered' => $open->items()->where('status', 'answered')->count(), 'total' => $open->items()->count(),
            ] : null,
            'lengths' => config('cognitive.session_lengths'),
            'defaultMinutes' => $user->settingsOrDefault()->default_session_minutes ?? 30,
            'plans' => collect(config('cognitive.session_lengths'))->mapWithKeys(fn ($m) => [$m => collect($composer->blocks($m, $weekday, $user))
                ->map(fn ($b) => ['block' => $b['block'], 'label' => $b['label'], 'minutes' => $b['minutes']])->values()])->all(),
            'program' => $progress->program($user),
            'overview' => $progress->overview($user),
        ]);
    }

    public function history(Request $request): Response
    {
        $sessions = $request->user()->dailySessions()->whereIn('status', [DailySession::STATUS_COMPLETED, DailySession::STATUS_ABANDONED])
            ->withCount(['items', 'attempts', 'attempts as correct_count' => fn ($q) => $q->where('is_correct', true)])
            ->latest('started_at')->paginate(15)
            ->through(fn (DailySession $s) => [
                'uuid' => $s->uuid, 'kind' => $s->kind, 'status' => $s->status, 'planned_minutes' => $s->planned_minutes,
                'started_at' => $s->started_at->toIso8601String(), 'active_seconds' => $s->active_seconds,
                'items' => $s->items_count, 'answered' => $s->attempts_count, 'correct' => $s->correct_count,
            ]);

        return Inertia::render('training/History', ['sessions' => $sessions]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'minutes' => ['required', 'integer', Rule::in(config('cognitive.session_lengths'))],
        ]);
        $session = $this->sessions->start($request->user(), (int) $data['minutes']);

        return to_route('training.sessions.show', $session->uuid);
    }
}
