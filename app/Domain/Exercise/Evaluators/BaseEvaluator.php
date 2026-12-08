<?php

namespace App\Domain\Exercise\Evaluators;

use App\Domain\Exercise\Contracts\ExerciseEvaluator;
use App\Domain\Exercise\ExerciseDefinition;

abstract class BaseEvaluator implements ExerciseEvaluator
{
    public function version(): string
    {
        return class_basename(static::class).'@1';
    }

    /** @return list<string> */
    protected function requireKeys(array $data, array $keys, string $where): array
    {
        $errors = [];
        foreach ($keys as $key) {
            if (! array_key_exists($key, $data)) {
                $errors[] = "Falta «{$key}» en {$where}.";
            }
        }

        return $errors;
    }

    protected function isList(mixed $value): bool
    {
        return is_array($value) && array_is_list($value);
    }

    /** @return list<string> */
    protected function validateOptions(ExerciseDefinition $d, int $minCorrect, ?int $maxCorrect): array
    {
        $errors = [];
        $count = count($d->options);
        if ($count < 2 || $count > 8) {
            $errors[] = 'Debe haber entre 2 y 8 opciones.';
        }
        $keys = array_column($d->options, 'key');
        if (count($keys) !== count(array_unique($keys)) || in_array('', $keys, true)) {
            $errors[] = 'Las claves de opción deben ser únicas y no vacías.';
        }
        foreach ($d->options as $option) {
            if (trim($option['label']) === '') {
                $errors[] = "La opción {$option['key']} no tiene texto.";
            }
        }
        $correct = count($d->correctOptionKeys());
        if ($correct < $minCorrect || ($maxCorrect !== null && $correct > $maxCorrect)) {
            $errors[] = $maxCorrect === 1 ? 'Debe haber exactamente una opción correcta.' : "Debe haber al menos {$minCorrect} opciones correctas.";
        }

        return $errors;
    }

    /** Positional fraction of matching elements. */
    protected function positionalScore(array $expected, array $given, callable $equals): float
    {
        if ($expected === []) {
            return 0.0;
        }
        $hits = 0;
        foreach (array_values($expected) as $i => $value) {
            if (array_key_exists($i, $given) && $equals($value, $given[$i])) {
                $hits++;
            }
        }

        return $hits / count($expected);
    }
}
