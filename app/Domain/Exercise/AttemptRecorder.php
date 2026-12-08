<?php

namespace App\Domain\Exercise;

use App\Domain\Adaptive\ErrorClassifier;
use App\Domain\Exercise\Data\RecordAttemptData;
use App\Domain\Exercise\Events\AttemptGraded;
use App\Domain\Exercise\Exceptions\AttemptConflictException;
use App\Models\AttemptEvent;
use App\Models\ExerciseAttempt;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only writer of exercise_attempts.
 * - Idempotent by client UUID: same uuid + same response → returns the stored attempt (no duplicate).
 * - Same uuid + different response, or a second answer for an already graded item → conflict, nothing changes.
 * - Hints and revealed solutions are derived from server-side events, never from client flags.
 */
class AttemptRecorder
{
    public function __construct(
        private readonly EvaluatorRegistry $registry,
        private readonly ErrorClassifier $classifier,
    ) {}

    /** @return array{attempt: ExerciseAttempt, duplicate: bool} */
    public function record(User $user, RecordAttemptData $data): array
    {
        $hash = hash('sha256', json_encode(self::canonical($data->response)));

        if ($existing = ExerciseAttempt::where('uuid', $data->uuid)->first()) {
            return $this->resolveExisting($user, $existing, $hash);
        }

        $definition = ExerciseDefinition::fromVersion($data->version, $data->exercise->type);
        $evaluator = $this->registry->for($definition);

        if ($errors = $evaluator->validateResponse($definition, $data->response)) {
            throw ValidationException::withMessages(['response' => $errors]);
        }

        $result = $evaluator->evaluate($definition, $data->response);

        try {
            return DB::transaction(function () use ($user, $data, $hash, $result, $evaluator) {
                if ($data->sessionItem) {
                    $item = $data->sessionItem->newQuery()->lockForUpdate()->find($data->sessionItem->id);
                    if ($item->status === 'answered') {
                        throw new AttemptConflictException('Este ejercicio ya fue respondido y calificado.', $item->attempt?->id);
                    }
                }

                [$hints, $revealed, $shownAt] = $this->serverSignals($user, $data);
                $submittedAt = $data->submittedAt ?? now();
                $responseMs = $shownAt ? max(0, (int) $shownAt->diffInMilliseconds($submittedAt)) : $data->clientResponseMs;
                $error = $this->classifier->classify($user, $data->exercise, $data->version, $result->isCorrect, $result->mistakeTag, $responseMs);
                $itemMode = $data->sessionItem?->item_mode;

                $attempt = ExerciseAttempt::create([
                    'uuid' => $data->uuid,
                    'user_id' => $user->id,
                    'exercise_id' => $data->exercise->id,
                    'exercise_version_id' => $data->version->id,
                    'daily_session_id' => $data->sessionItem?->daily_session_id,
                    'session_item_id' => $data->sessionItem?->id,
                    'assessment_attempt_id' => $data->assessmentAttempt?->id,
                    'mode' => $revealed ? 'guided' : $data->mode,
                    'response' => $data->response,
                    'response_hash' => $hash,
                    'is_correct' => $result->isCorrect,
                    'score' => $result->score,
                    'evaluation_status' => $result->status,
                    'evaluator' => $evaluator->version(),
                    'mistake_tag' => $result->mistakeTag,
                    'error_category' => $error['category'],
                    'error_source' => $error['source'],
                    'self_explanation' => $data->selfExplanation !== null ? mb_substr(trim($data->selfExplanation), 0, 1000) : null,
                    // T4: the one-sentence explanation (rubric 0–2) or, for open responses, their rubric score.
                    'explanation_score' => $data->exercise->type === 'open_response' ? (int) round($result->score * 2)
                        : ($data->selfExplanation !== null && trim($data->selfExplanation) !== ''
                            ? app(ExplanationScorer::class)->score(mb_substr(trim($data->selfExplanation), 0, 1000), $data->version) : null),
                    'item_mode' => $revealed ? 'guided' : $itemMode,
                    'hints_used' => $hints,
                    'answer_revealed' => $revealed,
                    'notes_used' => $data->notesUsed,
                    'difficulty' => $data->exercise->difficulty,
                    'response_ms' => $responseMs !== null ? min($responseMs, 3_600_000) : null,
                    'active_ms' => $data->clientActiveMs !== null ? min(max(0, $data->clientActiveMs), 3_600_000) : null,
                    'shown_at' => $shownAt,
                    'submitted_at' => $submittedAt,
                    'source' => $data->source,
                ]);

                $attempt->feedback()->create(['kind' => 'evaluator', 'content' => [
                    'details' => $result->details, 'feedback' => $result->feedback, 'mistake_tag' => $result->mistakeTag,
                ]]);
                if ($error['behavior'] && $error['content'] && $error['behavior'] !== $error['content']) {
                    $attempt->feedback()->create(['kind' => 'classification', 'content' => $error]);
                }

                if ($data->sessionItem) {
                    $data->sessionItem->newQuery()->whereKey($data->sessionItem->id)->update(['status' => 'answered', 'updated_at' => now()]);
                }

                AttemptEvent::create([
                    'user_id' => $user->id, 'daily_session_id' => $attempt->daily_session_id, 'exercise_attempt_id' => $attempt->id,
                    'session_item_id' => $attempt->session_item_id, 'type' => 'submit', 'occurred_at' => $submittedAt,
                ]);

                AttemptGraded::dispatch($attempt);

                return ['attempt' => $attempt, 'duplicate' => false];
            });
        } catch (QueryException $e) {
            // Concurrent submission with the same uuid: the unique index wins, resolve as idempotent.
            if ($existing = ExerciseAttempt::where('uuid', $data->uuid)->first()) {
                return $this->resolveExisting($user, $existing, $hash);
            }
            throw $e;
        }
    }

    private function resolveExisting(User $user, ExerciseAttempt $existing, string $hash): array
    {
        if ($existing->user_id !== $user->id) {
            throw new AttemptConflictException('Identificador de intento no válido.');
        }
        if (! hash_equals($existing->response_hash, $hash)) {
            throw new AttemptConflictException('Ya existe un intento calificado con este identificador y otra respuesta.', $existing->id);
        }

        return ['attempt' => $existing, 'duplicate' => true];
    }

    /** @return array{0: int, 1: bool, 2: ?CarbonInterface} */
    private function serverSignals(User $user, RecordAttemptData $data): array
    {
        if (! $data->sessionItem) {
            return [0, false, null];
        }

        $events = AttemptEvent::where('user_id', $user->id)
            ->where('session_item_id', $data->sessionItem->id)
            ->whereIn('type', ['shown', 'hint', 'reveal'])
            ->get(['type', 'occurred_at']);

        return [
            min(255, $events->where('type', 'hint')->count()),
            $events->contains('type', 'reveal'),
            $events->where('type', 'shown')->sortBy('occurred_at')->first()?->occurred_at,
        ];
    }

    private static function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map([self::class, 'canonical'], $value);
    }
}
