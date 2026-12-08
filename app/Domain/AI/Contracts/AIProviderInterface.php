<?php

namespace App\Domain\AI\Contracts;

use App\Domain\AI\Data\AIRequest;
use App\Domain\AI\Data\AIResponse;
use App\Domain\AI\Exceptions\AIException;

interface AIProviderInterface
{
    public function name(): string;

    public function model(): string;

    public function isConfigured(): bool;

    /** @throws AIException */
    public function complete(AIRequest $request): AIResponse;
}
