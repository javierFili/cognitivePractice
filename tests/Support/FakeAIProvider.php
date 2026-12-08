<?php

namespace Tests\Support;

use App\Domain\AI\Contracts\AIProviderInterface;
use App\Domain\AI\Data\AIRequest;
use App\Domain\AI\Data\AIResponse;

/** Deterministic provider for business-logic tests. Records requests; replies from a queue. */
class FakeAIProvider implements AIProviderInterface
{
    /** @var list<AIRequest> */
    public array $requests = [];

    /** @param list<string|AIResponse> $replies */
    public function __construct(public array $replies = ['Respuesta de prueba.'], private readonly bool $configured = true) {}

    public function name(): string
    {
        return 'fake';
    }

    public function model(): string
    {
        return 'claude-haiku-5-5';
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function complete(AIRequest $request): AIResponse
    {
        $this->requests[] = $request;
        $reply = array_shift($this->replies) ?? 'Respuesta de prueba.';

        return $reply instanceof AIResponse ? $reply : new AIResponse($reply, 'fake', 'claude-haiku-5-5', 1000, 200, 120, 'end_turn');
    }
}
