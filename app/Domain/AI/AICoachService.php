<?php

namespace App\Domain\AI;

use App\Domain\Adaptive\ErrorPatternAnalyzer;
use App\Domain\Adaptive\LearningProgressService;
use App\Domain\AI\Contracts\AIProviderInterface;
use App\Domain\AI\Data\AIRequest;
use App\Domain\AI\Exceptions\AIException;
use App\Domain\Content\ErrorCategory;
use App\Domain\Exercise\EvaluatorRegistry;
use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Training\SessionService;
use App\Models\AiInteraction;
use App\Models\AttemptEvent;
use App\Models\DailySession;
use App\Models\ExerciseAttempt;
use App\Models\SessionItem;
use App\Models\User;
use App\Models\UserSkillState;
use Illuminate\Support\Str;

/**
 * Tutor features. Reads minimal context, writes only ai_* tables (plus a `hint` attempt event when an AI hint
 * is actually shown, so hint penalties stay honest). Never changes attempts, scores or skill states.
 */
class AICoachService
{
    public const CHAT_MODES = ['socratic' => 'tutor.socratic', 'programming' => 'tutor.programming', 'english' => 'tutor.english'];

    public function __construct(
        private readonly AIProviderInterface $provider,
        private readonly AIUsageGuard $guard,
        private readonly PromptRegistry $prompts,
        private readonly AnswerLeakFilter $leakFilter,
        private readonly EvaluatorRegistry $evaluators,
        private readonly ErrorPatternAnalyzer $errors,
        private readonly LearningProgressService $progress,
    ) {}

    public function status(User $user): array
    {
        return [
            'configured' => (bool) config('ai.enabled') && $this->provider->isConfigured(),
            'enabled_for_user' => (bool) $user->settingsOrDefault()->ai_enabled,
            'provider' => $this->provider->name(),
            'model' => $this->provider->model(),
            'language' => $user->settingsOrDefault()->ai_language ?? 'es',
        ];
    }

    /** Explanation of an already graded attempt (correct answer may be used: the user has seen it). */
    public function explainAttempt(User $user, ExerciseAttempt $attempt, ?string $language = null): AiInteraction
    {
        abort_unless($attempt->user_id === $user->id, 404);
        $attempt->loadMissing(['exercise', 'exerciseVersion.options']);
        $version = $attempt->exerciseVersion;
        $definition = ExerciseDefinition::fromVersion($version, $attempt->exercise->type);

        return $this->run($user, 'explain', 'tutor.explain', $this->tutorContext($user, $attempt->exercise->skill_id, $attempt->exercise->topic_id) + [
            'error_category' => $attempt->error_category ? ErrorCategory::from($attempt->error_category)->label() : ($attempt->is_correct ? 'ninguno (respuesta correcta)' : 'sin clasificar'),
            'type' => $attempt->exercise->type, 'difficulty' => $attempt->difficulty, 'prompt' => $version->prompt,
            'payload' => $this->publicPayload($version->payload), 'response' => $attempt->response,
            'result' => $attempt->is_correct ? 'correcta' : 'incorrecta (puntuación '.round((float) $attempt->score * 100).' %)',
            'correct' => $this->evaluators->for($definition)->correctResponse($definition),
            'explanation' => $version->explanation,
        ], language: $language, exerciseId: $attempt->exercise_id, attemptId: $attempt->id);
    }

    /** Socratic hint for a pending item. Discarded if it leaks the answer. */
    public function hint(User $user, DailySession $session, SessionItem $item, ?string $language = null): AiInteraction
    {
        abort_unless($session->user_id === $user->id && $item->daily_session_id === $session->id, 404);
        if (! $session->isOpen() || $item->status !== 'pending' || $session->paused_at) {
            throw new \DomainException('Solo puedes pedir pistas para el ejercicio actual de una sesión activa.');
        }
        // Ladder step 1: only after a written plan or 60 s of attempt (checked on the server, not only in the UI).
        app(SessionService::class)->assertHelpAllowed($session, $item);
        $version = $item->exerciseVersion()->with(['options', 'hints'])->first();
        $definition = ExerciseDefinition::fromVersion($version, $item->exercise->type);
        $correct = $this->evaluators->for($definition)->correctResponse($definition);
        $usedOfficial = AttemptEvent::where('session_item_id', $item->id)->where('type', 'hint')->whereNull('payload->source')->count();

        $plan = AttemptEvent::where('session_item_id', $item->id)->where('type', 'plan')->latest('id')->value('payload')['text'] ?? 'no escribió plan';
        $interaction = $this->run($user, 'hint', 'tutor.hint', $this->tutorContext($user, $item->exercise->skill_id, $item->exercise->topic_id) + [
            'plan' => $plan,
            'type' => $item->exercise->type, 'difficulty' => $item->exercise->difficulty, 'prompt' => $version->prompt,
            'payload' => $this->publicPayload($version->payload),
            'options' => $version->options->map(fn ($o) => $o->option_key.') '.$o->label)->implode(' | '),
            'hints' => $version->hints->take($usedOfficial)->pluck('content')->implode(' | ') ?: 'ninguna',
            'solution' => implode(' ', $version->solution_steps ?? []),
        ], language: $language, exerciseId: $item->exercise_id, validate: fn (string $text) => $this->leakFilter->leaks($text, $definition, $correct)
            ? 'La pista generada revelaba la respuesta y se descartó.' : null);

        if ($interaction->status === 'ok') {
            AttemptEvent::create([
                'user_id' => $user->id, 'daily_session_id' => $session->id, 'session_item_id' => $item->id,
                'type' => 'hint', 'payload' => ['source' => 'ai', 'interaction' => $interaction->uuid], 'occurred_at' => now(),
            ]);
        }

        return $interaction;
    }

    /**
     * «¿Voy bien?»: comments on the learner's reasoning before answering, without confirming the result.
     * Same leak filter as hints; counts as a hint for the mastery estimate.
     */
    public function reasoningFeedback(User $user, DailySession $session, SessionItem $item, string $reasoning, ?string $language = null): AiInteraction
    {
        abort_unless($session->user_id === $user->id && $item->daily_session_id === $session->id, 404);
        if (! $session->isOpen() || $item->status !== 'pending' || $session->paused_at) {
            throw new \DomainException('Solo puedes comentar tu razonamiento en el ejercicio actual de una sesión activa.');
        }
        if ($user->settingsOrDefault()->no_help_mode) {
            throw new \DomainException('El modo sin ayuda está activado: las ayudas aparecen después de responder.');
        }
        $reasoning = Str::limit(trim($reasoning), (int) config('ai.limits.message_max_chars'), '');
        if (mb_strlen($reasoning) < 15) {
            throw new \DomainException('Escribe tu razonamiento con un poco más de detalle.');
        }
        $version = $item->exerciseVersion()->with('options')->first();
        $definition = ExerciseDefinition::fromVersion($version, $item->exercise->type);
        $correct = $this->evaluators->for($definition)->correctResponse($definition);

        $interaction = $this->run($user, 'reasoning', 'tutor.reasoning_feedback', [
            'type' => $item->exercise->type, 'difficulty' => $item->exercise->difficulty, 'prompt' => $version->prompt,
            'payload' => $this->publicPayload($version->payload),
            'options' => $version->options->map(fn ($o) => $o->option_key.') '.$o->label)->implode(' | '),
            'reasoning' => $reasoning, 'solution' => implode(' ', $version->solution_steps ?? []),
        ], language: $language, exerciseId: $item->exercise_id, userMessage: $reasoning,
            validate: fn (string $text) => $this->leakFilter->leaks($text, $definition, $correct) ? 'El comentario revelaba la respuesta y se descartó.' : null);

        if ($interaction->status === 'ok') {
            AttemptEvent::create([
                'user_id' => $user->id, 'daily_session_id' => $session->id, 'session_item_id' => $item->id,
                'type' => 'hint', 'payload' => ['source' => 'ai_reasoning', 'interaction' => $interaction->uuid], 'occurred_at' => now(),
            ]);
        }

        return $interaction;
    }

    /** «Otra forma de resolverlo»: alternative methods, only after the attempt is graded. */
    public function methods(User $user, ExerciseAttempt $attempt, ?string $language = null): AiInteraction
    {
        abort_unless($attempt->user_id === $user->id, 404);
        $attempt->loadMissing(['exercise', 'exerciseVersion.options']);
        $version = $attempt->exerciseVersion;
        $definition = ExerciseDefinition::fromVersion($version, $attempt->exercise->type);

        return $this->run($user, 'methods', 'tutor.methods', [
            'type' => $attempt->exercise->type, 'difficulty' => $attempt->difficulty, 'prompt' => $version->prompt,
            'payload' => $this->publicPayload($version->payload),
            'correct' => $this->evaluators->for($definition)->correctResponse($definition),
            'explanation' => $version->explanation,
        ], language: $language, exerciseId: $attempt->exercise_id, attemptId: $attempt->id);
    }

    /** Minimal authorized context (AI_TUTOR_PERSONALIZATION.md §3): state, top error categories, preferences. No identity. */
    public function tutorContext(User $user, int $skillId, int $topicId): array
    {
        $state = UserSkillState::where('user_id', $user->id)->where('skill_id', $skillId)->value('state') ?? 'no_evidence';
        $top = ExerciseAttempt::query()->join('exercises', 'exercises.id', '=', 'exercise_attempts.exercise_id')
            ->where('exercise_attempts.user_id', $user->id)->where('exercises.topic_id', $topicId)
            ->where('exercise_attempts.created_at', '>=', now()->subDays(30))->whereNotNull('exercise_attempts.error_category')
            ->groupBy('exercise_attempts.error_category')->orderByRaw('COUNT(*) DESC')->limit(2)
            ->pluck('exercise_attempts.error_category')
            ->map(fn ($c) => ErrorCategory::from($c)->label())->implode(', ');

        return [
            'state' => self::STATE_LABELS[$state] ?? $state,
            'top_errors' => $top ?: 'sin datos',
            'preferences' => implode(', ', $user->profile?->learning_preferences ?? []) ?: 'sin preferencias registradas',
        ];
    }

    public const STATE_LABELS = [
        'no_evidence' => 'sin evidencia', 'learning' => 'aprendiendo', 'developing' => 'en desarrollo',
        'provisional' => 'dominado provisional', 'mastered' => 'dominado', 'recover' => 'a recuperar',
    ];

    public function chat(User $user, ?string $threadUuid, string $message, string $mode = 'socratic', ?string $language = null): AiInteraction
    {
        $promptKey = self::CHAT_MODES[$mode] ?? 'tutor.socratic';
        $threadUuid = $threadUuid && Str::isUuid($threadUuid) ? $threadUuid : (string) Str::uuid();
        $message = Str::limit(trim($message), (int) config('ai.limits.message_max_chars'), '');

        $history = AiInteraction::where('user_id', $user->id)->where('thread_uuid', $threadUuid)->where('status', 'ok')
            ->latest('id')->limit((int) config('ai.limits.chat_history_turns'))->get()->reverse()
            ->flatMap(fn ($i) => [['role' => 'user', 'content' => '<usuario>'.$i->user_message.'</usuario>'], ['role' => 'assistant', 'content' => (string) $i->response_text]])
            ->values()->all();

        return $this->run($user, 'chat', $promptKey, ['context' => $this->learnerContext($user), 'message' => $message],
            language: $language, history: $history, threadUuid: $threadUuid, userMessage: $message);
    }

    public function errorAnalysis(User $user, ?string $language = null): AiInteraction
    {
        $skills = collect($this->progress->skills($user))->where('evidence', '>', 0)
            ->map(fn ($s) => "{$s['name']}: {$s['mastery']} (nivel {$s['difficulty']}, {$s['evidence']} intentos)")->values();
        $errors = collect($this->errors->topPatterns($user, null, 30, 8))->map(fn ($e) => "{$e['label']} ×{$e['count']} ({$this->joinList($e['topics'])})");
        if ($skills->isEmpty()) {
            throw new \DomainException('Todavía no hay suficientes respuestas para analizar. Completa algunas sesiones primero.');
        }
        $program = $this->progress->program($user);

        return $this->run($user, 'error_analysis', 'tutor.error_analysis', [
            'skills' => $skills->implode('; '), 'errors' => $errors->implode('; ') ?: 'sin errores repetidos',
            'adherence' => $program && $program['adherence'] !== null ? round($program['adherence'] * 100).' %' : 'sin programa',
        ], language: $language);
    }

    /** Narrative for a weekly report: optional, failures are swallowed by the caller. */
    public function weeklyNarrative(User $user, array $metrics): AiInteraction
    {
        return $this->run($user, 'report', 'report.weekly', ['metrics' => $metrics]);
    }

    /**
     * Core call: guard → interaction → provider → validation → usage log.
     *
     * @param  (callable(string): ?string)|null  $validate  returns a reason to block, or null
     */
    public function run(User $user, string $kind, string $promptKey, array $vars, ?string $language = null, array $history = [],
        ?string $threadUuid = null, ?string $userMessage = null, ?int $exerciseId = null, ?int $attemptId = null, ?callable $validate = null): AiInteraction
    {
        $prompt = $this->prompts->get($promptKey);
        $language = in_array($language, ['es', 'en'], true) ? $language : ($user->settingsOrDefault()->ai_language ?? 'es');
        $interaction = AiInteraction::create([
            'user_id' => $user->id, 'thread_uuid' => $threadUuid ?? (string) Str::uuid(), 'kind' => $kind,
            'exercise_id' => $exerciseId, 'exercise_attempt_id' => $attemptId, 'ai_prompt_version_id' => $prompt->id,
            'language' => $language, 'user_message' => $userMessage, 'status' => 'pending', 'created_at' => now(),
        ]);

        try {
            $this->guard->assertCanUse($user);
        } catch (AIException $e) {
            $interaction->update(['status' => 'limited', 'response_text' => $e->getMessage(), 'validation' => ['code' => $e->errorCode]]);
            if ($e->errorCode === 'limit_reached') {
                $this->guard->log($user, $interaction->id, $kind, null, 'limited', $e->errorCode);
            }
            throw $e;
        }

        $request = new AIRequest(
            system: PromptRegistry::render($prompt->system_prompt, ['language' => $language === 'en' ? 'inglés' : 'español']),
            messages: [...$history, ['role' => 'user', 'content' => PromptRegistry::render($prompt->template, $vars)]],
            kind: $kind,
            maxTokens: (int) config("ai.max_tokens.{$kind}", 2000),
        );

        try {
            $response = $this->provider->complete($request);
        } catch (AIException $e) {
            $interaction->update(['status' => 'error', 'validation' => ['code' => $e->errorCode]]);
            $this->guard->log($user, $interaction->id, $kind, null, 'error', $e->errorCode);
            throw $e;
        }

        $text = self::sanitize($response->text);
        [$status, $reason] = match (true) {
            $response->refused => ['refused', 'El proveedor de IA declinó responder a esta solicitud.'],
            $text === '' => ['error', 'La IA devolvió una respuesta vacía.'],
            default => ['ok', $validate ? $validate($text) : null],
        };
        if ($status === 'ok' && $reason !== null) {
            $status = 'blocked';
        }

        $interaction->update([
            'status' => $status,
            'response_text' => $status === 'ok' ? $text : null,
            'validation' => ['reason' => $reason, 'model' => $response->model, 'stop_reason' => $response->stopReason],
        ]);
        $this->guard->log($user, $interaction->id, $kind, $response, $status);

        return $interaction;
    }

    /** Plain text/Markdown only: strip HTML, control characters and cap the length. */
    public static function sanitize(string $text): string
    {
        $text = strip_tags($text);
        $text = preg_replace('/[^\P{C}\n\t]/u', '', $text) ?? '';

        return Str::limit(trim($text), 6000);
    }

    private function learnerContext(User $user): string
    {
        $skills = collect($this->progress->skills($user));
        $weak = $skills->where('evidence', '>', 0)->sortBy('mastery')->take(3)->map(fn ($s) => "{$s['name']} ({$s['mastery']}/100)")->implode(', ');
        $errors = collect($this->errors->topPatterns($user, null, 30, 3))->pluck('label')->implode(', ');

        return 'Contexto del aprendiz (agregado): habilidades más débiles: '.($weak ?: 'sin datos aún').'; errores frecuentes: '.($errors ?: 'sin datos').'.';
    }

    private function publicPayload(?array $payload): array
    {
        return collect($payload ?? [])->except(['display_seconds'])->all();
    }

    private function joinList(array $items): string
    {
        return implode(', ', array_slice($items, 0, 3));
    }
}
