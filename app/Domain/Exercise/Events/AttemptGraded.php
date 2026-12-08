<?php

namespace App\Domain\Exercise\Events;

use App\Models\ExerciseAttempt;
use Illuminate\Foundation\Events\Dispatchable;

class AttemptGraded
{
    use Dispatchable;

    public function __construct(public readonly ExerciseAttempt $attempt) {}
}
