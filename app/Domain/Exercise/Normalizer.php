<?php

namespace App\Domain\Exercise;

use Illuminate\Support\Str;

final class Normalizer
{
    /** Lowercase, strip accents and punctuation at the edges, collapse whitespace. */
    public static function text(string $value): string
    {
        $value = Str::lower(self::stripAccents(trim($value)));
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return preg_replace('/^[\s.,;:!¡¿?"\']+|[\s.,;:!¡¿?"\']+$/u', '', $value) ?? $value;
    }

    /** Removes all whitespace (code cloze answers: "i<n" == "i < n"). Case-sensitive. */
    public static function code(string $value): string
    {
        return preg_replace('/\s+/u', '', trim($value)) ?? '';
    }

    /** Trims each line and drops trailing empty lines (program output comparison). */
    public static function output(string $value): string
    {
        $lines = array_map('rtrim', preg_split('/\r\n|\r|\n/', trim($value)) ?: []);
        $lines = array_map('trim', $lines);

        return implode("\n", $lines);
    }

    /** Parses "3/4", "0,75", "75%", "-2", "1 1/2" into a float; null when not numeric. */
    public static function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        if (! is_string($value)) {
            return null;
        }

        $v = trim(str_replace(['%', '€', '$', "\u{00A0}"], '', $value));
        $v = str_replace(',', '.', $v);

        // Mixed number: "1 1/2" or "-1 1/2"
        if (preg_match('/^(-?)(\d+)\s+(\d+)\s*\/\s*(\d+)$/', $v, $m) && (int) $m[4] !== 0) {
            return ($m[1] === '-' ? -1 : 1) * ((int) $m[2] + (int) $m[3] / (int) $m[4]);
        }

        // Spaces only allowed around a fraction bar or after the sign ("3 / 4", "- 2"); "1 4 2 5" is not a number.
        $v = preg_replace('/\s*\/\s*/', '/', $v) ?? $v;
        $v = preg_replace('/^-\s+/', '-', $v) ?? $v;
        if (preg_match('/\s/', $v)) {
            return null;
        }

        if (preg_match('/^(-?\d+(?:\.\d+)?)\/(-?\d+(?:\.\d+)?)$/', $v, $m)) {
            return (float) $m[2] == 0.0 ? null : (float) $m[1] / (float) $m[2];
        }

        return is_numeric($v) ? (float) $v : null;
    }

    /** Removes diacritics and unifies typographic quotes, keeping symbols such as ■ □ → ∧. */
    public static function stripAccents(string $value): string
    {
        $value = strtr($value, ['’' => "'", '‘' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-', "\u{00A0}" => ' ']);
        if (class_exists(\Normalizer::class)) {
            $decomposed = \Normalizer::normalize($value, \Normalizer::FORM_D);
            if ($decomposed !== false) {
                return preg_replace('/\p{Mn}+/u', '', $decomposed) ?? $value;
            }
        }

        return Str::ascii($value);
    }

    public static function token(mixed $value): string
    {
        return self::text(is_scalar($value) ? (string) $value : '');
    }
}
