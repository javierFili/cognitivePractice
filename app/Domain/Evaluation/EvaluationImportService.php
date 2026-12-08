<?php

namespace App\Domain\Evaluation;

use App\Models\AssessmentAttempt;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Imports evaluations taken with the standalone test, exported from its Dashboard («Exportar JSON», format
 * `cognitivex-export`; decision D19). Each session is validated and scored again with the engine; sessions already
 * imported (same session id) are skipped. Imported sessions are history only: they never become a prior.
 */
class EvaluationImportService
{
    public const MAX_SESSIONS = 200;

    public function __construct(
        private readonly EvaluationService $evaluations,
        private readonly EvaluationScoringVerifier $verifier,
    ) {}

    /** @return array{added: int, skipped: int, errors: list<string>, attempts: list<string>} */
    public function import(User $user, array $data): array
    {
        $out = ['added' => 0, 'skipped' => 0, 'errors' => [], 'attempts' => []];
        if (($data['format'] ?? null) !== 'cognitivex-export' || ! is_array($data['history'] ?? null) || ! array_is_list($data['history'])) {
            $out['errors'][] = 'El archivo no es una exportación válida del test (formato «cognitivex-export»).';

            return $out;
        }
        if (count($data['history']) > self::MAX_SESSIONS) {
            $out['errors'][] = 'El archivo tiene demasiadas evaluaciones (máximo '.self::MAX_SESSIONS.').';

            return $out;
        }
        $assessment = $this->evaluations->assessment();

        foreach ($data['history'] as $i => $session) {
            $label = 'Evaluación '.($i + 1);
            if ($why = $this->basicProblem($session)) {
                $out['errors'][] = "{$label}: {$why}.";

                continue;
            }
            $sessionId = mb_substr((string) $session['id'], 0, 64);
            if ($user->assessmentAttempts()->where('external_session_id', $sessionId)->exists()) {
                $out['skipped']++;

                continue;
            }
            $verification = $this->verifier->verify($session, validate: true);
            if (is_array($verification) && ! ($verification['ok'] ?? false)) {
                $out['errors'][] = "{$label}: ".($verification['error'] ?? 'no se pudo verificar').'.';

                continue;
            }
            $started = CarbonImmutable::createFromTimestampMs((int) $session['createdAt']);
            $finished = isset($session['finishedAt']) ? CarbonImmutable::createFromTimestampMs((int) $session['finishedAt']) : $started;

            $attempt = DB::transaction(function () use ($user, $assessment, $session, $sessionId, $started, $finished, $verification) {
                $attempt = AssessmentAttempt::create([
                    'user_id' => $user->id, 'assessment_id' => $assessment->id, 'status' => 'in_progress',
                    'form' => $session['form'], 'seed' => (int) ($session['seed'] ?? 0) & 0xFFFFFFFF,
                    'engine_version' => (string) ($session['appVersion'] ?? 'desconocida'), 'source' => 'imported_json',
                    'external_session_id' => $sessionId,
                    'engine_state' => json_encode(['seq' => PHP_INT_MAX, 'session' => $session], JSON_UNESCAPED_UNICODE),
                    'conditions' => ['imported_at' => now()->toIso8601String(), 'interruptions' => (int) ($session['interruptions'] ?? 0),
                        'discards' => (int) ($session['discards'] ?? 0), 'modules' => $session['moduleIds'], 'seq' => $session['seq'] ?? null],
                    'started_at' => $started, 'completed_at' => $finished,
                ]);
                $attempt->setRelation('assessment', $assessment);
                $this->evaluations->persistResults($attempt, $session, $verification);

                return $attempt;
            });
            $out['added']++;
            $out['attempts'][] = $attempt->uuid;
        }

        return $out;
    }

    private function basicProblem(mixed $s): ?string
    {
        return match (true) {
            ! is_array($s) => 'no es un objeto',
            ! is_string($s['id'] ?? null) || $s['id'] === '' => 'sin identificador',
            ! in_array($s['form'] ?? null, ['A', 'B'], true) => 'forma no válida',
            ! is_numeric($s['createdAt'] ?? null) => 'fecha no válida',
            ($s['status'] ?? null) !== 'finished' => 'la evaluación no está terminada',
            ! is_array($s['moduleIds'] ?? null) || ! is_array($s['modules'] ?? null) => 'módulos no válidos',
            ! is_array($s['results']['modules'] ?? null) => 'faltan los resultados',
            default => null,
        };
    }
}
