<?php

namespace App\Domain\Sync;

use App\Domain\Evaluation\EvaluationService;
use App\Domain\Exercise\Exceptions\AttemptConflictException;
use App\Domain\Training\SessionService;
use App\Models\SyncEvent;
use App\Models\User;
use App\Models\UserDevice;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Applies offline-queued items exactly once. Each item carries a client uuid; sync_events has a unique
 * (user, client_uuid) so replays return the stored result. Conflicts never overwrite graded data.
 */
class SyncService
{
    public const MAX_ITEMS = 50;

    public function __construct(private readonly SessionService $sessions) {}

    /** @param list<array> $items @return list<array{client_uuid: string, status: string, result: array}> */
    public function apply(User $user, array $items, ?UserDevice $device = null): array
    {
        $out = [];
        foreach (array_slice($items, 0, self::MAX_ITEMS) as $item) {
            $out[] = $this->applyOne($user, $item, $device);
        }

        return $out;
    }

    private function applyOne(User $user, array $item, ?UserDevice $device): array
    {
        $clientUuid = (string) ($item['client_uuid'] ?? '');
        $hash = hash('sha256', json_encode($item['payload'] ?? []));

        if ($existing = SyncEvent::where('user_id', $user->id)->where('client_uuid', $clientUuid)->first()) {
            $status = hash_equals($existing->payload_hash, $hash) ? $existing->status : 'conflict';

            return ['client_uuid' => $clientUuid, 'status' => $status, 'result' => $status === 'conflict'
                ? ['message' => 'El mismo identificador se envió con otro contenido.'] : ($existing->result ?? [])];
        }

        [$status, $result] = match ($item['type'] ?? null) {
            'attempt' => $this->attempt($user, $item['payload'] ?? []),
            'evaluation_state', 'evaluation_finish' => $this->evaluation($user, (string) $item['type'], $item['payload'] ?? []),
            default => ['rejected', ['message' => 'Tipo de elemento no soportado.']],
        };

        try {
            SyncEvent::create([
                'user_id' => $user->id, 'user_device_id' => $device?->id, 'client_uuid' => $clientUuid,
                'item_type' => (string) ($item['type'] ?? 'unknown'), 'payload_hash' => $hash,
                'status' => $status, 'result' => $result, 'received_at' => now(),
            ]);
        } catch (QueryException) {
            // A concurrent request stored it first: the attempt itself is idempotent, so the outcome is the same.
        }

        return ['client_uuid' => $clientUuid, 'status' => $status, 'result' => $result];
    }

    /**
     * Cognitive Evaluation answered offline (decision D28): the engine snapshot (idempotent by sequence number) or the
     * finished session. @return array{0: string, 1: array}
     */
    private function evaluation(User $user, string $type, array $p): array
    {
        $attempt = $user->assessmentAttempts()->where('uuid', (string) ($p['attempt_uuid'] ?? ''))
            ->whereHas('assessment', fn ($q) => $q->where('kind', EvaluationService::KIND))->with('assessment')->first();
        if (! $attempt || ! is_array($p['session'] ?? null)) {
            return ['rejected', ['message' => 'Evaluación no válida.']];
        }
        $evaluations = app(EvaluationService::class);
        try {
            if ($type === 'evaluation_state') {
                $r = $evaluations->saveState($user, $attempt, max(1, (int) ($p['seq'] ?? 0)), $p['session'], (array) ($p['conditions'] ?? []));

                return [$r['saved'] ? 'applied' : 'duplicate', $r];
            }
            $done = $evaluations->finish($user, $attempt, $p['session'], (array) ($p['conditions'] ?? []));

            return ['applied', ['status' => $done->status, 'scoring_status' => $done->scoring_status]];
        } catch (ConflictHttpException $e) {
            return [$attempt->refresh()->status === 'completed' ? 'duplicate' : 'conflict', ['message' => $e->getMessage()]];
        }
    }

    /** @return array{0: string, 1: array} */
    private function attempt(User $user, array $p): array
    {
        $session = $user->dailySessions()->where('uuid', (string) ($p['session_uuid'] ?? ''))->first();
        $item = $session?->items()->whereKey((int) ($p['item_id'] ?? 0))->first();
        if (! $session || ! $item || ! is_array($p['response'] ?? null) || ! is_string($p['attempt_uuid'] ?? null)) {
            return ['rejected', ['message' => 'Elemento no válido.']];
        }

        $submittedAt = null;
        if (isset($p['submitted_at']) && strtotime((string) $p['submitted_at'])) {
            // Client time is accepted only within a sane window (not future, not older than 7 days).
            $t = CarbonImmutable::parse((string) $p['submitted_at']);
            $submittedAt = $t->isFuture() || $t->lt(now()->subDays(7)) ? null : $t;
        }

        try {
            $r = $this->sessions->answer($user, $session, $item, $p['attempt_uuid'], $p['response'],
                isset($p['client_ms']) ? (int) $p['client_ms'] : null, isset($p['active_ms']) ? (int) $p['active_ms'] : null, 'offline', $submittedAt);

            return [$r['duplicate'] ? 'duplicate' : 'applied', ['attempt_uuid' => $r['attempt']->uuid, 'is_correct' => $r['attempt']->is_correct]];
        } catch (AttemptConflictException $e) {
            return ['conflict', ['message' => $e->getMessage()]];
        } catch (ValidationException $e) {
            return ['rejected', ['message' => 'Respuesta no válida.', 'errors' => $e->errors()]];
        } catch (\DomainException $e) {
            return ['rejected', ['message' => $e->getMessage()]];
        }
    }
}
