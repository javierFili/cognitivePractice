<?php

namespace App\Domain\AI\Providers;

use App\Domain\AI\Contracts\AIProviderInterface;
use App\Domain\AI\Data\AIRequest;
use App\Domain\AI\Data\AIResponse;
use App\Domain\AI\Exceptions\AIException;

/** Used when no provider is configured: the platform keeps working, AI features report "not configured". */
class NullProvider implements AIProviderInterface
{
    public function name(): string
    {
        return 'null';
    }

    public function model(): string
    {
        return 'none';
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function complete(AIRequest $request): AIResponse
    {
        throw AIException::notConfigured();
    }
}
