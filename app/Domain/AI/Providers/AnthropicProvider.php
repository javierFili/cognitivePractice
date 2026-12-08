<?php

namespace App\Domain\AI\Providers;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\RateLimitException;
use App\Domain\AI\Contracts\AIProviderInterface;
use App\Domain\AI\Data\AIRequest;
use App\Domain\AI\Data\AIResponse;
use App\Domain\AI\Exceptions\AIException;
use Closure;

/**
 * Claude via the official Anthropic PHP SDK (anthropic-ai/sdk). Uses the beta Messages endpoint so the
 * server-side refusal `fallbacks: "default"` option can be sent; a final `refusal` stop reason is surfaced
 * as a refused response, never as partial content.
 */
class AnthropicProvider implements AIProviderInterface
{
    /** @param (Closure(): Client)|null $clientFactory test seam */
    public function __construct(private readonly array $config, private readonly ?Closure $clientFactory = null) {}

    public function name(): string
    {
        return 'anthropic';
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
        $client = $this->clientFactory ? ($this->clientFactory)() : new Client(apiKey: $this->config['api_key']);
        $started = hrtime(true);

        try {
            $message = $client->beta->messages->create(
                maxTokens: $request->maxTokens,
                messages: $request->messages,
                model: $this->model(),
                system: $request->system,
                outputConfig: ['effort' => $this->config['effort'] ?? 'low'],
                fallbacks: ($this->config['fallbacks'] ?? false) ? 'default' : null,
                betas: ($this->config['fallbacks'] ?? false) ? [$this->config['fallbacks_beta']] : null,
                requestOptions: ['timeout' => (float) config('ai.timeout_seconds', 45), 'maxRetries' => 2],
            );
        } catch (RateLimitException) {
            throw AIException::provider('rate_limited');
        } catch (APIConnectionException) {
            throw AIException::provider('connection_error');
        } catch (APIStatusException $e) {
            throw AIException::provider('http_'.$e->getCode());
        }

        $text = '';
        if ($message->stopReason !== 'refusal') {
            foreach ($message->content as $block) {
                if (($block->type ?? null) === 'text') {
                    $text .= $block->text;
                }
            }
        }

        return new AIResponse(
            text: trim($text),
            provider: $this->name(),
            model: $message->model,
            inputTokens: (int) $message->usage->inputTokens + (int) ($message->usage->cacheReadInputTokens ?? 0) + (int) ($message->usage->cacheCreationInputTokens ?? 0),
            outputTokens: (int) $message->usage->outputTokens,
            latencyMs: (int) ((hrtime(true) - $started) / 1_000_000),
            stopReason: $message->stopReason,
            refused: $message->stopReason === 'refusal',
        );
    }
}
