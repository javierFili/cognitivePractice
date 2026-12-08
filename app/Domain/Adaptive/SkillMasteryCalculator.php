<?php

namespace App\Domain\Adaptive;

use App\Domain\Adaptive\Data\EvidenceItem;
use App\Domain\Adaptive\Data\MasteryEstimate;

/**
 * adaptive-v1 smoothed Bayesian estimate, kept for `adaptive:replay --engine=v1` (v2: MasteryIndicatorCalculator). Pure function of its inputs: no DB, no clock.
 * Evidence must be ordered from most recent to oldest. Speed never increases mastery.
 */
class SkillMasteryCalculator
{
    public function __construct(private readonly array $config = []) {}

    private function c(string $key): mixed
    {
        return data_get($this->config ?: config('adaptive.v1'), $key);
    }

    /** @param list<EvidenceItem> $evidence */
    public function calculate(array $evidence, float $prior, int $recommendedDifficulty): MasteryEstimate
    {
        $evidence = array_slice(array_values($evidence), 0, (int) $this->c('window'));
        $m0 = (float) $this->c('prior_weight');
        [$minW, $maxW] = $this->c('difficulty_weight_bounds');

        $sumW = 0.0;
        $sumWE = 0.0;
        $hints = 0;
        $transfer = 0;
        $sessions = [];
        $atLevel = [];
        $timeRatios = [];

        foreach ($evidence as $k => $item) {
            $effective = $item->score * (1 - (float) $this->c('hint_penalty') * $item->hintsUsed);
            $effective = max($effective, (float) $this->c('hint_floor') * $item->score);
            if ($item->revealed) {
                $effective *= (float) $this->c('revealed_factor');
            }

            $wd = 1 + (float) $this->c('difficulty_weight_step') * ($item->difficulty - $recommendedDifficulty);
            // A failure on an easier item weighs more, a success on a harder item weighs more.
            if ($item->score < 0.5) {
                $wd = 1 - (float) $this->c('difficulty_weight_step') * ($item->difficulty - $recommendedDifficulty);
            }
            $wd = min($maxW, max($minW, $wd));
            $wr = ((float) $this->c('recency_decay')) ** $k;
            $wt = $item->firstTime ? (float) $this->c('transfer_first_weight') : (float) $this->c('transfer_repeat_weight');
            $w = $wd * $wr * $wt;

            $sumW += $w;
            $sumWE += $w * $effective;
            $hints += $item->hintsUsed > 0 || $item->revealed ? 1 : 0;
            if ($item->firstTime && $item->score >= 0.8 && $item->hintsUsed === 0 && ! $item->revealed) {
                $transfer++;
            }
            if ($item->sessionId !== null) {
                $sessions[$item->sessionId] = true;
            }
            if ($item->atCurrentLevel) {
                $atLevel[] = $item;
            }
            if ($item->timeRatio !== null) {
                $timeRatios[] = $item->timeRatio;
            }
        }

        $n = count($evidence);
        $mastery = ($sumWE + $m0 * $prior) / ($sumW + $m0);
        $recent = array_slice($evidence, 0, 10);
        $recentAtLevel = array_slice($atLevel, 0, (int) $this->c('step_down.recent'));
        sort($timeRatios);

        return new MasteryEstimate(
            mastery: round(max(0.0, min(1.0, $mastery)), 4),
            prior: $prior,
            evidence: $n,
            sessions: count($sessions),
            accuracyRecent: $recent ? array_sum(array_map(fn ($i) => $i->score, $recent)) / count($recent) : null,
            hintRate: $n ? $hints / $n : 0.0,
            transferCorrect: $transfer,
            atLevel: count($atLevel),
            sessionsAtLevel: count(array_unique(array_filter(array_map(fn ($i) => $i->sessionId, $atLevel)))),
            accuracyAtLevelRecent: $recentAtLevel ? array_sum(array_map(fn ($i) => $i->score, $recentAtLevel)) / count($recentAtLevel) : null,
            medianTimeRatio: $timeRatios ? $timeRatios[intdiv(count($timeRatios), 2)] : null,
        );
    }

    public function band(float $mastery): string
    {
        $bands = $this->c('bands');

        return match (true) {
            $mastery >= $bands['advance'] => 'advance',
            $mastery >= $bands['consolidate'] => 'consolidate',
            $mastery >= $bands['vary'] => 'vary',
            default => 'reinforce',
        };
    }
}
