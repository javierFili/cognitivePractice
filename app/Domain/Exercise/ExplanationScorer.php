<?php

namespace App\Domain\Exercise;

use App\Models\ExerciseVersion;

/**
 * Deterministic rubric (0–2) for the one-sentence explanation asked in focus blocks (T4, GENERAL_COGNITIVE_TRANSFER.md
 * §3). It does not judge correctness — the answer is already graded — only whether the explanation states a reason
 * with the ideas of the solution:
 *   0 = empty, too short or unrelated · 1 = a reason OR the key ideas · 2 = a reason AND ≥ 2 key ideas.
 * The AI never sets this value (it may only suggest, decision D25).
 */
class ExplanationScorer
{
    public const VERSION = 'explanation-rubric-v1';

    private const CONNECTORS = ['porque', 'ya que', 'puesto que', 'dado que', 'por tanto', 'por lo tanto', 'entonces', 'así que',
        'de modo que', 'luego', 'implica', 'significa', 'si ', 'como ', 'debido', 'because', 'therefore', 'so ', 'since'];

    private const STOPWORDS = ['para', 'como', 'pero', 'porque', 'entonces', 'cada', 'este', 'esta', 'estos', 'estas', 'cual', 'cuál',
        'donde', 'cuando', 'desde', 'hasta', 'sobre', 'entre', 'tiene', 'tienen', 'puede', 'pueden', 'todos', 'todas', 'solo', 'sólo',
        'también', 'respuesta', 'correcta', 'opción', 'resultado', 'that', 'this', 'with', 'from', 'have', 'which', 'there'];

    public function score(?string $explanation, ExerciseVersion $version): ?int
    {
        if ($explanation === null) {
            return null;
        }
        $text = ' '.mb_strtolower(trim($explanation)).' ';
        $words = $this->words($text);
        if (count($words) < 4) {
            return 0;
        }
        $reason = false;
        foreach (self::CONNECTORS as $c) {
            if (str_contains($text, $c) || str_contains($text, ' '.trim($c).' ')) {
                $reason = true;
                break;
            }
        }
        $reason = $reason || (bool) preg_match('/[=<>→]|\d+\s*[x×*\/+-]\s*\d+/u', $text);

        $source = mb_strtolower($version->explanation.' '.implode(' ', (array) ($version->solution_steps ?? [])));
        $key = array_unique(array_filter($this->words($source), fn ($w) => mb_strlen($w) >= 5 && ! in_array($w, self::STOPWORDS, true)));
        $overlap = count(array_intersect(array_unique($words), $key))
            + count(array_intersect($this->numbers($text), $this->numbers($source)));

        return match (true) {
            $reason && $overlap >= 2 => 2,
            $reason || $overlap >= 2 => 1,
            default => 0,
        };
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        preg_match_all('/[\p{L}]{3,}/u', $text, $m);

        return array_map(fn ($w) => $this->stem($w), $m[0]);
    }

    /** @return list<string> */
    private function numbers(string $text): array
    {
        preg_match_all('/\d+(?:[.,]\d+)?/', $text, $m);

        return array_values(array_unique($m[0]));
    }

    /** Light normalisation so «divisores»/«divisor» or «rotación»/«rotar» match. */
    private function stem(string $word): string
    {
        $word = strtr($word, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);

        return mb_substr($word, 0, 6);
    }
}
