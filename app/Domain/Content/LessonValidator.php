<?php

namespace App\Domain\Content;

/** Validates micro-lessons (database/content/_meta/lessons/*.json). */
class LessonValidator
{
    /** @return list<string> */
    public function validate(array $l): array
    {
        $e = [];
        foreach (['topic', 'title', 'summary', 'body', 'method', 'worked_example', 'key_ideas'] as $f) {
            if (empty($l[$f])) {
                $e[] = "Campo obligatorio ausente: {$f}.";
            }
        }
        if ($e) {
            return $e;
        }
        $len = fn ($v) => mb_strlen(trim((string) $v));
        if ($len($l['title']) > 120) {
            $e[] = 'title supera 120 caracteres.';
        }
        if ($len($l['summary']) > 300) {
            $e[] = 'summary supera 300 caracteres.';
        }
        if ($len($l['body']) < 200 || $len($l['body']) > 3500) {
            $e[] = 'body debe tener entre 200 y 3500 caracteres.';
        }
        $steps = $l['method']['steps'] ?? null;
        if (empty($l['method']['name']) || ! is_array($steps) || ! array_is_list($steps) || count($steps) < 2 || count($steps) > 6) {
            $e[] = 'method necesita name y entre 2 y 6 steps.';
        }
        $we = $l['worked_example'];
        if (empty($we['problem']) || empty($we['answer']) || ! is_array($we['steps'] ?? null) || count($we['steps']) < 2) {
            $e[] = 'worked_example necesita problem, answer y al menos 2 steps.';
        }
        if (! is_array($l['key_ideas']) || count($l['key_ideas']) < 2 || count($l['key_ideas']) > 5) {
            $e[] = 'key_ideas debe tener entre 2 y 5 elementos.';
        }
        if (isset($l['common_pitfalls']) && (! is_array($l['common_pitfalls']) || count($l['common_pitfalls']) > 5)) {
            $e[] = 'common_pitfalls debe ser una lista de hasta 5 elementos.';
        }
        $json = json_encode($l, JSON_UNESCAPED_UNICODE) ?: '';
        if (preg_match('/<\s*\/?\s*(script|iframe|object|embed|style|img|svg|link|meta|a\s)|javascript:|<[^>]*\bon[a-z]+\s*=/i', $json)) {
            $e[] = 'La lección no puede incluir HTML ni scripts.';
        }

        return $e;
    }
}
