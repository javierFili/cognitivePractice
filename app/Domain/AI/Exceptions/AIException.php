<?php

namespace App\Domain\AI\Exceptions;

use RuntimeException;

/** Safe, user-presentable AI failure. `code` is stored in ai_usage_logs.error_code; provider details are not. */
class AIException extends RuntimeException
{
    public function __construct(public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }

    public static function notConfigured(): self
    {
        return new self('not_configured', 'El asistente de IA no está configurado en esta instancia.');
    }

    public static function disabled(): self
    {
        return new self('disabled', 'El asistente de IA está desactivado en tus preferencias.');
    }

    public static function limit(string $message): self
    {
        return new self('limit_reached', $message);
    }

    public static function provider(string $code = 'provider_error'): self
    {
        return new self($code, 'El servicio de IA no respondió correctamente. Inténtalo más tarde; puedes seguir entrenando sin IA.');
    }
}
