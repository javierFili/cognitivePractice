<?php

namespace App\Domain\Adaptive;

use App\Domain\Adaptive\Data\AttemptEvidence;

/**
 * Transfer profile T1–T5 of one skill (docs/GENERAL_COGNITIVE_TRANSFER.md §3). Pure; evidence most recent first,
 * primary-skill attempts only. Each component is null (invalid) without its minimum evidence, never 0.
 *
 * - T1 known: attempts of items already seen, or in a format practised ≥ `known_after` times.
 * - T2 new: first attempt of never-seen items in an already practised format.
 * - T3 retention: first attempts ≥ 7 days after the previous practice of the topic (= I6).
 * - T4 explanation: written explanation rubric (0–2 → 0–1) on correct answers.
 * - T5 other context: first attempts in a format practised fewer than `new_format_below` times.
 * Gaps: familiarity = T1 − T2, transfer = T2 − T5.
 */
class TransferProfileCalculator
{
    public function __construct(private readonly array $config = []) {}

    private function c(string $key): mixed
    {
        return data_get($this->config ?: config('adaptive'), $key);
    }

    /** @param list<AttemptEvidence> $evidence */
    public function calculate(array $evidence): array
    {
        $min = $this->c('transfer.min');
        $knownAfter = (int) $this->c('transfer.known_after');
        $chronological = array_reverse($evidence);

        $practised = [];
        $t1 = $t2 = $t5 = $t3 = $t4 = [];
        $formats = [];
        foreach ($chronological as $e) {
            $count = $e->format !== null ? ($practised[$e->format] ?? 0) : 0;
            if (! $e->firstTime || ($e->format !== null && $count >= $knownAfter)) {
                $t1[] = $e->score;
            }
            if ($e->firstTime && $e->format !== null && ! $e->newFormat && ! $e->retention) {
                $t2[] = $e->score;
            }
            if ($e->firstTime && $e->format !== null && $e->newFormat && ! $e->retention) {
                $t5[] = $e;
            }
            if ($e->firstTime && $e->retention) {
                $t3[] = $e->score;
            }
            if ($e->explanationScore !== null && $e->correct()) {
                $t4[] = min(2, max(0, $e->explanationScore)) / 2;
            }
            if ($e->format !== null) {
                $practised[$e->format] = $count + 1;
                $formats[$e->format]['n'] = ($formats[$e->format]['n'] ?? 0) + 1;
                if ($e->independent()) {
                    $formats[$e->format]['independent'][] = $e->score;
                }
            }
        }

        $rate = fn (array $scores, int $minimum) => [
            'value' => count($scores) >= $minimum ? round(array_sum($scores) / count($scores), 4) : null,
            'n' => count($scores),
            'valid' => count($scores) >= $minimum,
        ];
        arsort($practised);
        $main = array_key_first($practised);
        // Other context = formats other than the most practised one (its own first steps are not transfer).
        $t5 = array_values(array_filter($t5, fn (AttemptEvidence $e) => $e->format !== $main));

        $T1 = $rate($t1, $min['t1']);
        $T2 = $rate($t2, $min['t2']);
        $T3 = $rate($t3, $min['t3']);
        $T4 = $rate($t4, $min['t4']);
        $T5 = $rate(array_map(fn ($e) => $e->score, $t5), $min['t5']);

        // Formats (other than the most practised) answered correctly at the first attempt.
        $transferred = array_values(array_unique(array_map(fn ($e) => $e->format, array_filter($t5, fn ($e) => $e->correct()))));
        sort($transferred);
        $byFormat = [];
        foreach ($formats as $format => $f) {
            $ind = $f['independent'] ?? [];
            $byFormat[$format] = ['n' => $f['n'], 'independent' => count($ind), 'accuracy' => $ind ? round(array_sum($ind) / count($ind), 4) : null];
        }
        ksort($byFormat);

        return [
            't1' => $T1, 't2' => $T2, 't3' => $T3, 't4' => $T4, 't5' => $T5,
            'familiarity_gap' => $T1['valid'] && $T2['valid'] ? round($T1['value'] - $T2['value'], 4) : null,
            'transfer_gap' => $T2['valid'] && $T5['valid'] ? round($T2['value'] - $T5['value'], 4) : null,
            'main_format' => $main,
            'formats_transferred' => $transferred,
            'by_format' => $byFormat,
        ];
    }
}
