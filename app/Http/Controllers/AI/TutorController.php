<?php

namespace App\Http\Controllers\AI;

use App\Domain\AI\AICoachService;
use App\Http\Controllers\Controller;
use App\Models\AiInteraction;
use App\Models\ExerciseAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TutorController extends Controller
{
    public function __construct(private readonly AICoachService $coach) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $thread = $request->query('thread');
        $threads = AiInteraction::where('user_id', $user->id)->where('kind', 'chat')
            ->selectRaw('thread_uuid, MIN(created_at) as started_at, MAX(id) as last_id, COUNT(*) as turns')
            ->groupBy('thread_uuid')->orderByDesc('last_id')->limit(20)->get();
        $firstMessages = AiInteraction::whereIn('thread_uuid', $threads->pluck('thread_uuid'))->where('user_id', $user->id)
            ->orderBy('id')->get(['thread_uuid', 'user_message'])->unique('thread_uuid')->pluck('user_message', 'thread_uuid');

        return Inertia::render('ai/Tutor', [
            'status' => $this->coach->status($user),
            'threads' => $threads->map(fn ($t) => ['uuid' => $t->thread_uuid, 'title' => Str::limit((string) ($firstMessages[$t->thread_uuid] ?? 'Conversación'), 60), 'turns' => $t->turns, 'started_at' => $t->started_at]),
            'thread' => is_string($thread) && Str::isUuid($thread) ? $thread : null,
            'messages' => is_string($thread) ? AiInteraction::where('user_id', $user->id)->where('thread_uuid', $thread)->orderBy('id')->get()
                ->map(fn (AiInteraction $i) => $this->present($i)) : [],
            'analyses' => AiInteraction::where('user_id', $user->id)->where('kind', 'error_analysis')->where('status', 'ok')->latest('id')->limit(3)->get()
                ->map(fn (AiInteraction $i) => $this->present($i)),
            'modes' => array_keys(AICoachService::CHAT_MODES),
        ]);
    }

    public function chat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:'.config('ai.limits.message_max_chars')],
            'thread' => ['nullable', 'uuid'],
            'mode' => ['nullable', Rule::in(array_keys(AICoachService::CHAT_MODES))],
            'language' => ['nullable', 'in:es,en'],
        ]);
        $interaction = $this->coach->chat($request->user(), $data['thread'] ?? null, $data['message'], $data['mode'] ?? 'socratic', $data['language'] ?? null);

        return response()->json($this->present($interaction));
    }

    public function explain(Request $request, string $attempt): JsonResponse
    {
        $model = ExerciseAttempt::where('uuid', $attempt)->where('user_id', $request->user()->id)->firstOrFail();

        return response()->json($this->present($this->coach->explainAttempt($request->user(), $model, $request->input('language'))));
    }

    public function hint(Request $request, string $session, int $item): JsonResponse
    {
        $s = $request->user()->dailySessions()->where('uuid', $session)->firstOrFail();
        $i = $s->items()->whereKey($item)->firstOrFail();

        return response()->json($this->present($this->coach->hint($request->user(), $s, $i, $request->input('language'))));
    }

    public function reasoning(Request $request, string $session, int $item): JsonResponse
    {
        $data = $request->validate(['reasoning' => ['required', 'string', 'max:'.config('ai.limits.message_max_chars')], 'language' => ['nullable', 'in:es,en']]);
        $s = $request->user()->dailySessions()->where('uuid', $session)->firstOrFail();
        $i = $s->items()->whereKey($item)->firstOrFail();

        return response()->json($this->present($this->coach->reasoningFeedback($request->user(), $s, $i, $data['reasoning'], $data['language'] ?? null)));
    }

    public function methods(Request $request, string $attempt): JsonResponse
    {
        $model = ExerciseAttempt::where('uuid', $attempt)->where('user_id', $request->user()->id)->firstOrFail();

        return response()->json($this->present($this->coach->methods($request->user(), $model, $request->input('language'))));
    }

    public function analysis(Request $request): JsonResponse
    {
        return response()->json($this->present($this->coach->errorAnalysis($request->user(), $request->input('language'))));
    }

    private function present(AiInteraction $i): array
    {
        return [
            'uuid' => $i->uuid, 'thread' => $i->thread_uuid, 'kind' => $i->kind, 'status' => $i->status,
            'user_message' => $i->user_message, 'text' => $i->response_text,
            'notice' => match ($i->status) {
                'blocked' => $i->validation['reason'] ?? 'Respuesta descartada por la validación.',
                'refused' => 'El proveedor de IA declinó esta solicitud.',
                'error' => 'La IA no pudo responder.',
                'limited' => $i->response_text,
                default => null,
            },
            'created_at' => $i->created_at?->toIso8601String(),
        ];
    }
}
