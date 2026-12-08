<?php

namespace App\Http\Controllers\Training;

use App\Domain\AI\AICoachService;
use App\Domain\Content\ErrorCategory;
use App\Domain\Training\PracticeErrorService;
use App\Domain\Training\SessionService;
use App\Http\Controllers\Controller;
use App\Models\DailySession;
use App\Models\Exercise;
use App\Models\SessionItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Session runner. Sessions and items are resolved by uuid/id and then checked against the authenticated
 * user: a foreign session is a 404 (no existence leak).
 */
class SessionController extends Controller
{
    public function __construct(private readonly SessionService $sessions) {}

    public function show(Request $request, string $uuid): Response
    {
        $session = $this->owned($request, $uuid);
        $current = $session->isOpen() ? $this->sessions->currentItem($session) : null;
        $items = $session->items()->get(['id', 'position', 'block', 'status']);

        return Inertia::render('training/Session', [
            'session' => [
                'uuid' => $session->uuid,
                'kind' => $session->kind,
                'status' => $session->status,
                'planned_minutes' => $session->planned_minutes,
                'started_at' => $session->started_at->toIso8601String(),
                'paused' => (bool) $session->paused_at,
                'pause_seconds' => $session->pause_seconds,
                'blocks' => $session->plan['blocks'] ?? [],
                'reflection' => $session->reflection,
                'calibrating' => (bool) ($session->plan['calibrating'] ?? false),
                'source' => $session->plan['source'] ?? null,
            ],
            'items' => $items->map(fn ($i) => ['id' => $i->id, 'position' => $i->position, 'block' => $i->block, 'status' => $i->status])->values(),
            'current' => $current ? $this->sessions->present($session, $current) : null,
            'upcoming' => $this->sessions->upcoming($session, $current),
            'summary' => $session->isOpen() ? null : $this->sessions->summary($session),
            'guidedMode' => (bool) $request->user()->settingsOrDefault()->guided_mode,
            'noHelpMode' => (bool) $request->user()->settingsOrDefault()->no_help_mode,
            'failed' => $session->isOpen() ? $this->sessions->failedForReflection($session) : [],
            'errorCategories' => collect(['conceptual', 'procedural', 'interpretation', 'memory', 'attention', 'reasoning', 'unknown'])
                ->map(fn ($c) => ['value' => $c, 'label' => ErrorCategory::from($c)->label()])->values(),
            'aiAvailable' => (fn ($st) => $st['configured'] && $st['enabled_for_user'])(app(AICoachService::class)->status($request->user())),
            'review' => $session->isOpen() ? null : $session->attempts()->with(['exercise', 'exerciseVersion.options'])->orderBy('id')->get()
                ->map(fn ($a) => ['prompt' => $a->exerciseVersion->prompt, 'is_correct' => $a->is_correct, 'score' => (float) $a->score,
                    'feedback' => $this->sessions->feedbackFor($a)])->values(),
        ]);
    }

    public function hint(Request $request, string $uuid, int $item): JsonResponse
    {
        [$session, $sessionItem] = $this->ownedItem($request, $uuid, $item);

        return response()->json($this->sessions->hint($request->user(), $session, $sessionItem));
    }

    public function plan(Request $request, string $uuid, int $item): JsonResponse
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:1000']]);
        [$session, $sessionItem] = $this->ownedItem($request, $uuid, $item);

        return response()->json($this->sessions->plan($request->user(), $session, $sessionItem, $data['text']));
    }

    public function help(Request $request, string $uuid, int $item): JsonResponse
    {
        [$session, $sessionItem] = $this->ownedItem($request, $uuid, $item);

        return response()->json($this->sessions->helpState($session, $sessionItem));
    }

    public function lesson(Request $request, string $uuid, int $item): JsonResponse
    {
        [$session, $sessionItem] = $this->ownedItem($request, $uuid, $item);
        $this->sessions->viewLesson($request->user(), $session, $sessionItem);

        return response()->json(['ok' => true]);
    }

    public function reveal(Request $request, string $uuid, int $item): JsonResponse
    {
        [$session, $sessionItem] = $this->ownedItem($request, $uuid, $item);

        return response()->json($this->sessions->reveal($request->user(), $session, $sessionItem));
    }

    public function answer(Request $request, string $uuid, int $item): JsonResponse
    {
        $data = $request->validate([
            'attempt_uuid' => ['required', 'uuid'],
            'response' => ['present', 'array'],
            'client_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
            'active_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
            'self_explanation' => ['nullable', 'string', 'max:1000'],
            'notes_used' => ['nullable', 'boolean'],
        ]);
        [$session, $sessionItem] = $this->ownedItem($request, $uuid, $item);
        $result = $this->sessions->answer($request->user(), $session, $sessionItem, $data['attempt_uuid'], $data['response'],
            $data['client_ms'] ?? null, $data['active_ms'] ?? null, selfExplanation: $data['self_explanation'] ?? null,
            notesUsed: (bool) ($data['notes_used'] ?? false));

        return response()->json(['duplicate' => $result['duplicate'], 'feedback' => $result['feedback']], $result['duplicate'] ? 200 : 201);
    }

    public function skip(Request $request, string $uuid, int $item): RedirectResponse
    {
        [$session, $sessionItem] = $this->ownedItem($request, $uuid, $item);
        $this->sessions->skip($request->user(), $session, $sessionItem);

        return back();
    }

    public function pause(Request $request, string $uuid): RedirectResponse
    {
        $this->sessions->pause($request->user(), $this->owned($request, $uuid));

        return back();
    }

    public function resume(Request $request, string $uuid): RedirectResponse
    {
        $this->sessions->resume($request->user(), $this->owned($request, $uuid));

        return back();
    }

    public function complete(Request $request, string $uuid): RedirectResponse
    {
        $data = $request->validate([
            'reflection' => ['nullable', 'string', 'max:2000'],
            'self_classification' => ['nullable', 'array', 'max:40'],
            'self_classification.*' => ['string', 'in:conceptual,procedural,interpretation,memory,attention,reasoning,unknown'],
        ]);
        $this->sessions->complete($request->user(), $this->owned($request, $uuid), $data['reflection'] ?? null, $data['self_classification'] ?? []);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sesión completada.']);

        return to_route('training.sessions.show', $uuid);
    }

    public function abandon(Request $request, string $uuid): RedirectResponse
    {
        $this->sessions->abandon($request->user(), $this->owned($request, $uuid));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sesión abandonada. Lo que respondiste queda guardado.']);

        return to_route('training.index');
    }

    public function practice(Request $request, string $exercise): RedirectResponse
    {
        $model = Exercise::published()->where('uuid', $exercise)->firstOrFail();
        $session = $this->sessions->startSingle($request->user(), $model);

        return to_route('training.sessions.show', $session->uuid);
    }

    /** «Practicar este error» from a failed attempt of the user. */
    public function practiceError(Request $request, string $attempt): RedirectResponse
    {
        $data = $request->validate(['ai' => ['nullable', 'boolean']]);
        $model = $request->user()->attempts()->where('uuid', $attempt)->firstOrFail();
        $result = app(PracticeErrorService::class)->start($request->user(), $model, (bool) ($data['ai'] ?? false));
        if ($result['source'] === 'ai_practice') {
            Inertia::flash('toast', ['type' => 'info', 'message' => 'Práctica generada por IA: no cuenta para tu dominio hasta que se revise.']);
        }

        return to_route('training.sessions.show', $result['session']->uuid);
    }

    private function owned(Request $request, string $uuid): DailySession
    {
        return $request->user()->dailySessions()->where('uuid', $uuid)->firstOrFail();
    }

    /** @return array{0: DailySession, 1: SessionItem} */
    private function ownedItem(Request $request, string $uuid, int $item): array
    {
        $session = $this->owned($request, $uuid);

        return [$session, $session->items()->whereKey($item)->firstOrFail()];
    }
}
