<?php

namespace App\Domain\Evaluation;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Scores a finished session again on the server with the same engine files the browser used
 * (scripts/cognitive-test/rescore.cjs, decision D18). Returns null when Node is not available: the attempt is
 * then kept as client_scored and the result page says so.
 */
class EvaluationScoringVerifier
{
    /** @return array<string, mixed>|null */
    public function verify(array $session, bool $validate = false): ?array
    {
        $binary = $this->binary();
        if ($binary === null) {
            return null;
        }
        try {
            $process = new Process([$binary, base_path('scripts/cognitive-test/rescore.cjs')], base_path(), ['CX_ENGINE_DIR' => EngineManifest::directory()]);
            $process->setInput(json_encode(['session' => $session, 'validate' => $validate], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            $process->setTimeout((int) config('cognitive.evaluation.verify_timeout', 60));
            $process->run();
            if (! $process->isSuccessful()) {
                report(new \RuntimeException('rescore.cjs failed: '.mb_substr($process->getErrorOutput(), 0, 500)));

                return null;
            }
            $out = json_decode($process->getOutput(), true);

            return is_array($out) ? $out : null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    public function available(): bool
    {
        return $this->binary() !== null;
    }

    private function binary(): ?string
    {
        $configured = (string) config('cognitive.evaluation.node_binary', 'node');
        if ($configured === '') {
            return null;
        }
        if (str_contains($configured, DIRECTORY_SEPARATOR)) {
            return is_executable($configured) ? $configured : null;
        }

        return (new ExecutableFinder)->find($configured);
    }
}
