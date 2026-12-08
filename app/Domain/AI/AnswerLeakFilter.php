<?php

namespace App\Domain\AI;

use App\Domain\Exercise\ExerciseDefinition;
use App\Domain\Exercise\Normalizer;

/**
 * Blocks AI hints that reveal the answer. Checks the normalized text for the correct values the evaluator
 * accepts (numbers, accepted texts, correct option labels/keys, cloze blanks, code output, sequence values).
 * Conservative: when in doubt the hint is discarded and the official hint is used instead.
 */
class AnswerLeakFilter
{
    public function leaks(string $text, ExerciseDefinition $definition, array $correctResponse): bool
    {
        $haystack = ' '.Normalizer::text($text).' ';

        foreach ($this->needles($definition, $correctResponse) as $needle) {
            $n = Normalizer::text((string) $needle);
            if ($n === '') {
                continue;
            }
            // Short tokens (numbers, single letters) must appear as standalone words; longer ones as substrings.
            if (mb_strlen($n) <= 3 || is_numeric($n)) {
                if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($n, '/').'(?![\p{L}\p{N}])/u', $haystack)) {
                    return true;
                }
            } elseif (str_contains($haystack, $n)) {
                return true;
            }
        }

        // "la respuesta es / la opción correcta es" phrasing is never allowed in a hint.
        return (bool) preg_match('/(la )?(respuesta|opcion|solucion)( correcta)? es\b|the (correct )?answer is/u', $haystack);
    }

    /** @return list<string> */
    private function needles(ExerciseDefinition $d, array $r): array
    {
        $needles = [];
        $flatten = function ($v) use (&$flatten, &$needles) {
            if (is_array($v)) {
                array_walk($v, $flatten);
            } elseif (is_scalar($v) && ! is_bool($v)) {
                $needles[] = (string) $v;
            }
        };

        $type = $d->type->value;
        if (in_array($type, ['single_choice', 'multiple_choice', 'pattern_recognition', 'vocabulary', 'debugging'], true)) {
            foreach ($d->options as $o) {
                if ($o['correct'] && mb_strlen(trim($o['label'])) >= 3) {
                    $needles[] = $o['label'];
                }
            }
        }
        if ($type === 'numeric' && isset($d->answerKey['value'])) {
            $v = (float) $d->answerKey['value'];
            $needles[] = rtrim(rtrim(number_format($v, 4, '.', ''), '0'), '.');
            $needles[] = str_replace('.', ',', rtrim(rtrim(number_format($v, 4, '.', ''), '0'), '.'));
        }
        if ($type === 'true_false') {
            return [];
        }
        foreach (['accepted', 'values', 'blanks', 'output', 'items'] as $key) {
            if (isset($d->answerKey[$key])) {
                $flatten($d->answerKey[$key]);
            }
        }
        if (in_array($type, ['code_tracing', 'short_programming', 'grammar', 'sequence_completion', 'text_answer', 'vocabulary'], true)) {
            $flatten($r);
        }

        // Single-character needles (e.g. "8") are too noisy unless the item is numeric/sequence.
        return array_values(array_unique(array_filter($needles, fn ($n) => mb_strlen(trim($n)) >= 2 || in_array($type, ['numeric', 'sequence_completion', 'code_tracing'], true))));
    }
}
