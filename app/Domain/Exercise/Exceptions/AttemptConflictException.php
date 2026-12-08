<?php

namespace App\Domain\Exercise\Exceptions;

use RuntimeException;

/** Raised when a client tries to re-submit a different answer for something already graded. */
class AttemptConflictException extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $existingAttemptId = null)
    {
        parent::__construct($message);
    }
}
