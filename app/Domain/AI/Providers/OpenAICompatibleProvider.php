<?php

namespace App\Domain\AI\Providers;

use App\Domain\AI\Contracts\AIProviderInterface;
use App\Domain\AI\Data\AIRequest;
use App\Domain\AI\Data\AIResponse;
use App\Domain\AI\Exceptions\AIException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Chat Completions adapter shared by OpenAI and DeepSeek (DeepSeek exposes the same request/response
 * shape at its own base URL). Implemented with Laravel's HTTP client; keys are sent only server-side.
 */
class OpenAICompatibleProvider implements AIProviderInterface
{
    public function __construct(private readonly string $providerName, private readonly array $config) {}

    public function name(): string
    {
        return $this->providerName;
    }

    public function model(): string
    {
        return (string) $this->config['model'];
    }

    public function isConfigured(): bool
    {
        return filled($this->config['api_key'] ?? null);
    }

    public function complete(AIRequest $request): AIResponse
    {
        if (! $this->isConfigured()) {
            throw AIException::notConfigured();
        }
        $started = hrtime(true);

        try {
            $response = Http::withToken($this->config['api_key'])
                ->acceptJson()
                ->timeout((int) config('ai.timeout_seconds', 45))
                ->retry(2, 500, fn ($e) => $e instanceof ConnectionException || in_array($e->response?->status(), [429, 500, 502, 503], true), throw: false)
                ->post(rtrim($this->config['base_url'], '/').'/chat/completions', [
                    'model' => $this->model(),
                    'max_tokens' => $request->maxTokens,
                    'messages' => array_merge([['role' => 'system', 'content' => $request->system]], $request->messages),
                ]);
        } catch (ConnectionException) {
            throw AIException::provider('connection_error');
        }

        if ($response->status() === 429) {
            throw AIException::provider('rate_limited');
        }
        if (! $response->successful()) {
            throw AIException::provider('http_'.$response->status());
        }

        $choice = $response->json('choices.0');
        $finish = $choice['finish_reason'] ?? null;
        $refused = $finish === 'content_filter' || filled($choice['message']['refusal'] ?? null);

        return new AIResponse(
            text: $refused ? '' : trim((string) ($choice['message']['content'] ?? '')),
            provider: $this->name(),
            model: (string) ($response->json('model') ?? $this->model()),
            inputTokens: (int) $response->json('usage.prompt_tokens', 0),
            outputTokens: (int) $response->json('usage.completion_tokens', 0),
            latencyMs: (int) ((hrtime(true) - $started) / 1_000_000),
            stopReason: $finish,
            refused: $refused,
        );
    }
}
