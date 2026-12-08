<?php

namespace App\Domain\Exercise;

use App\Domain\Exercise\Contracts\ExerciseEvaluator;
use Illuminate\Contracts\Container\Container;

class EvaluatorRegistry
{
    public function __construct(private readonly Container $container) {}

    public function for(ExerciseDefinition $definition): ExerciseEvaluator
    {
        return $this->container->make($definition->type->evaluatorClass($definition));
    }
}
