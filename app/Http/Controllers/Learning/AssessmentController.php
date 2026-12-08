<?php

namespace App\Http\Controllers\Learning;

use App\Domain\Assessment\AssessmentService;
use App\Http\Controllers\Controller;
use App\Models\AssessmentAttempt;
use App\Models\AssessmentItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssessmentController extends Controller
{
    public function __construct(private readonly AssessmentService $assessments) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('assessments/Index', [
            'available' => $this->assessments->available($user)->map(fn ($row) => [
                'code' => $row['code'], 'title' => $row['title'], 'kind' => $row['kind'], 'description' => $row['description'],
                'minutes' => $row['minutes'], 'sections' => $row['sections'], 'completed' => $row['completed'], 'due' => $row['due'],
                'last' => $row['last'] ? ['uuid' => $row['last']->uuid, 'status' => $row['last']->status,
                    'date' => ($row['last']->completed_at ?? $row['last']->started_at)?->toIso8601String()] : null,
            ])->values(),
            'trainingDay' => $this->assessments->trainingDay($user),
            'history' => $user->assessmentAttempts()->with(['assessment:id,title,kind', 'results'])
                ->whereHas('assessment', fn ($q) => $q->whereNotIn('kind', ['external_baseline', 'external_followup']))
                ->latest('id')->limit(30)->get()
                ->map(fn (AssessmentAttempt $a) => [
                    'uuid' => $a->uuid, 'title' => $a->assessment->title, 'kind' => $a->assessment->kind, 'status' => $a->status,
                    'started_at' => $a->started_at?->toIso8601String(), 'completed_at' => $a->completed_at?->toIso8601String(),
                    'overall' => $a->results->count() ? round((float) $a->results->avg('normalized'), 1) : null,
                    'conditions' => $a->conditions,
                ]),
        ]);
    }

    public function start(Request $request, string $code): RedirectResponse
    {
        $conditions = $request->validate([
            'sleep_hours' => ['nullable', 'numeric', 'between:0,16'],
            'energy' => ['nullable', 'integer', 'between:1,5'],
            'stress' => ['nullable', 'integer', 'between:1,5'],
            'distractions' => ['nullable', 'in:none,some,many'],
            'device' => ['nullable', 'in:desktop,laptop,tablet,mobile'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $attempt = $this->assessments->startPersonal($request->user(), $code, array_filter($conditions, fn ($v) => $v !== null));

        return to_route('assessments.attempts.show', $attempt->uuid);
    }

    public function show(Request $request, string $uuid): Response
    {
        $attempt = $this->owned($request, $uuid);

        return Inertia::render('assessments/Attempt', [
            'attempt' => [
                'uuid' => $attempt->uuid, 'status' => $attempt->status, 'title' => $attempt->assessment->title,
                'kind' => $attempt->assessment->kind, 'minutes' => $attempt->assessment->time_limit_minutes,
                'started_at' => $attempt->started_at->toIso8601String(),
            ],
            'items' => $attempt->status === 'in_progress' ? $this->assessments->items($attempt) : [],
            'report' => $attempt->status === 'completed' ? $this->assessments->report($request->user(), $attempt) : null,
        ]);
    }

    public function answer(Request $request, string $uuid, int $item): JsonResponse
    {
        $data = $request->validate([
            'attempt_uuid' => ['required', 'uuid'],
            'response' => ['present', 'array'],
            'client_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
        ]);
        $attempt = $this->owned($request, $uuid);
        $model = AssessmentItem::whereKey($item)->firstOrFail();
        $this->assessments->answer($request->user(), $attempt, $model, $data['attempt_uuid'], $data['response'], $data['client_ms'] ?? null);

        // No correctness is revealed until the assessment is finished.
        return response()->json(['saved' => true], 201);
    }

    public function finish(Request $request, string $uuid): RedirectResponse
    {
        $observed = $request->validate([
            'tab_switches' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'hidden_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);
        $this->assessments->finish($request->user(), $this->owned($request, $uuid), $observed);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evaluación terminada.']);

        return to_route('assessments.attempts.show', $uuid);
    }

    private function owned(Request $request, string $uuid): AssessmentAttempt
    {
        return $request->user()->assessmentAttempts()->where('uuid', $uuid)->with('assessment')->firstOrFail();
    }
}
