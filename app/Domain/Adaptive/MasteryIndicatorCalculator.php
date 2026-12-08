<?php

namespace App\Domain\Adaptive;

use App\Domain\Adaptive\Data\AttemptEvidence;
use App\Support\BetaDistribution;

/**
 * adaptive-v2.1 indicator vector I1–I7, transfer profile T1–T5, state and memorization signals
 * (ADAPTIVE_ENGINE_SPEC.md §1, §4, §5; GENERAL_COGNITIVE_TRANSFER.md §3).
 * Pure: no database, no clock. Evidence is ordered from most recent to oldest.
 * An indicator without its minimum evidence is reported as invalid (value null), never as 0.
 */
class MasteryIndicatorCalculator
{
    public function __construct(private readonly array $config = []) {}

    private function c(string $key): mixed
    {
        return data_get($this->config ?: config('adaptive'), $key);
    }

    /**
     * @param  list<AttemptEvidence>  $evidence
     * @return array<string, mixed>
     */
    public function calculate(array $evidence, float $prior, int $recommendedDifficulty, string $previousState = 'no_evidence', array $context = []): array
    {
        // Attempts where this skill is secondary (Level 4 integration, weight 0.4) only add weighted evidence to I1.
        $all = array_values($evidence);
        $evidence = array_values(array_filter($all, fn (AttemptEvidence $e) => $e->primary()));
        $min = $this->c('min');
        $n = count($evidence);

        $i1 = $this->precision($all, $prior, $recommendedDifficulty);
        $i2 = $this->consistency($evidence);
        $i3 = $this->complexity($evidence);
        $i4 = $this->fluency($evidence);

        $helped = count(array_filter($evidence, fn (AttemptEvidence $e) => ! $e->independent()));
        $i5 = ['value' => $n >= $min['i5'] ? round(1 - $helped / $n, 4) : null, 'n' => $n, 'valid' => $n >= $min['i5']];

        $retention = array_values(array_filter($evidence, fn (AttemptEvidence $e) => $e->retention && $e->firstTime));
        $i6 = $this->rate($retention, $min['i6']);
        $i6['last_two'] = array_map(fn (AttemptEvidence $e) => $e->score, array_slice($retention, 0, 2));

        // Transfer: first attempt of a never-seen family, once the skill already has some history.
        $chronological = array_reverse($evidence);
        $transfer = [];
        foreach ($chronological as $k => $e) {
            if ($k >= (int) $this->c('transfer_after') && $e->firstTime && $e->newFamily && ! $e->retention) {
                $transfer[] = $e;
            }
        }
        $i7 = $this->rate(array_reverse($transfer), $min['i7']);

        $independent = array_values(array_filter($evidence, fn (AttemptEvidence $e) => $e->independent()));
        $indicators = [
            'i1' => $i1, 'i2' => $i2, 'i3' => $i3, 'i4' => $i4, 'i5' => $i5, 'i6' => $i6, 'i7' => $i7,
            'evidence' => $n,
            'independent' => count($independent),
            'independent_sessions' => count(array_unique(array_filter(array_map(fn ($e) => $e->sessionId, $independent)))),
            'at_level' => $this->atLevel($evidence, $prior, $recommendedDifficulty),
            'errors' => $this->errorProfile($evidence),
            'secondary' => count($all) - $n,
            'transfer' => (new TransferProfileCalculator($this->config))->calculate($evidence),
        ];
        $indicators['memorization'] = $this->memorization($evidence, $indicators);
        $indicators['gates'] = $this->gates($indicators, $context);
        $indicators['state'] = $this->state($indicators, $previousState);

        return $indicators;
    }

    /** I1: Beta posterior with weighted evidence; decisions use the lower bound L80. */
    public function precision(array $evidence, float $prior, int $recommendedDifficulty): array
    {
        $m0 = (float) $this->c('prior_weight');
        [$minW, $maxW] = $this->c('difficulty_weight_bounds');
        $step = (float) $this->c('difficulty_weight_step');
        $alpha = $m0 * $prior;
        $beta = $m0 * (1 - $prior);

        foreach ($evidence as $k => $e) {
            $s = $e->score * (1 - (float) $this->c('hint_penalty') * $e->hintsUsed);
            $s = max($s, (float) $this->c('hint_floor') * $e->score);
            if ($e->revealed) {
                $s *= (float) $this->c('revealed_factor');
            }
            $delta = $e->difficulty - $recommendedDifficulty;
            // A success on a harder item weighs more; so does a failure on an easier one.
            $wd = min($maxW, max($minW, 1 + $step * ($e->score >= 0.5 ? $delta : -$delta)));
            $w = $wd * ((float) $this->c('recency_decay')) ** $k
                * ($e->firstTime ? 1.0 : (float) $this->c('repeat_weight'))
                * ($e->guided ? (float) $this->c('guided_factor') : 1.0)
                * $e->weight
                * ($e->selfAssessed ? (float) ($this->c('transfer.explanation_weight') ?? 1.0) : 1.0);
            $alpha += $w * $s;
            $beta += $w * (1 - $s);
        }

        $alpha = max($alpha, 1e-6);
        $beta = max($beta, 1e-6);
        $n = count(array_filter($evidence, fn (AttemptEvidence $e) => $e->primary()));

        return [
            'mean' => round($alpha / ($alpha + $beta), 4),
            'l80' => round(BetaDistribution::quantile((float) $this->c('credible_quantile'), $alpha, $beta), 4),
            'alpha' => round($alpha, 4),
            'beta' => round($beta, 4),
            'n' => $n,
            'valid' => $n >= $this->c('min.i1'),
        ];
    }

    /** I2: share of the last 4 sessions with practice whose accuracy was ≥ 0.7. */
    private function consistency(array $evidence): array
    {
        $sessions = [];
        foreach ($evidence as $e) {
            if ($e->sessionId === null) {
                continue;
            }
            $sessions[$e->sessionId][] = $e->score;
            if (count($sessions) > (int) $this->c('consistency.sessions')) {
                array_pop($sessions);
                break;
            }
        }
        $count = count($sessions);
        $good = count(array_filter($sessions, fn ($scores) => array_sum($scores) / count($scores) >= (float) $this->c('consistency.session_accuracy')));
        $valid = $count >= $this->c('min.i2_sessions');

        return ['value' => $valid ? round($good / $count, 4) : null, 'sessions' => $count, 'valid' => $valid];
    }

    /** I3: highest difficulty with ≥ 4 independent attempts at ≥ 0.75 accuracy. */
    private function complexity(array $evidence): array
    {
        $byDifficulty = [];
        foreach ($evidence as $e) {
            if ($e->independent() && $e->firstTime) {
                $byDifficulty[$e->difficulty][] = $e->score;
            }
        }
        krsort($byDifficulty);
        foreach ($byDifficulty as $difficulty => $scores) {
            if (count($scores) >= $this->c('min.i3_at_level') && array_sum($scores) / count($scores) >= (float) $this->c('complexity_accuracy')) {
                return ['value' => (int) $difficulty, 'valid' => true];
            }
        }

        return ['value' => null, 'valid' => false];
    }

    /** I4: median time ratio of independent correct answers. Informative only. */
    private function fluency(array $evidence): array
    {
        $ratios = array_values(array_filter(array_map(
            fn (AttemptEvidence $e) => $e->independent() && $e->correct() ? $e->timeRatio : null,
            $evidence,
        ), fn ($r) => $r !== null));
        sort($ratios);
        $valid = count($ratios) >= $this->c('min.i4');

        return ['value' => $valid ? round($ratios[intdiv(count($ratios), 2)], 3) : null, 'n' => count($ratios), 'valid' => $valid];
    }

    private function rate(array $items, int $min): array
    {
        $n = count($items);

        return [
            'value' => $n >= $min ? round(array_sum(array_map(fn ($e) => $e->score, $items)) / $n, 4) : null,
            'n' => $n,
            'valid' => $n >= $min,
        ];
    }

    /** Evidence at the current difficulty since the last change (for A2 and A5). */
    private function atLevel(array $evidence, float $prior, int $difficulty): array
    {
        $at = array_values(array_filter($evidence, fn (AttemptEvidence $e) => $e->atCurrentLevel));
        $independent = array_values(array_filter($at, fn (AttemptEvidence $e) => $e->independent()));
        $recent = array_slice($at, 0, (int) $this->c('step_down.recent'));

        return [
            'n' => count($at),
            'independent' => count($independent),
            'l80' => $independent ? $this->precision($independent, $prior, $difficulty)['l80'] : null,
            'sessions' => count(array_unique(array_filter(array_map(fn ($e) => $e->sessionId, $at)))),
            'new_variant_correct' => count(array_filter($independent, fn ($e) => $e->firstTime && $e->correct())),
            'recent_accuracy' => $recent ? round(array_sum(array_map(fn ($e) => $e->score, $recent)) / count($recent), 4) : null,
            'recent_n' => count($recent),
            'recent_sessions' => count(array_unique(array_filter(array_map(fn ($e) => $e->sessionId, $recent)))),
        ];
    }

    /** Error categories among the failures of the last 10 attempts (rule A3). */
    private function errorProfile(array $evidence): array
    {
        $cfg = $this->c('targeted_error');
        $failures = array_filter(array_slice($evidence, 0, (int) $cfg['window']), fn (AttemptEvidence $e) => ! $e->correct());
        $counts = [];
        foreach ($failures as $e) {
            $counts[$e->errorCategory ?? 'unknown'] = ($counts[$e->errorCategory ?? 'unknown'] ?? 0) + 1;
        }
        arsort($counts);
        $top = array_key_first($counts);
        $total = count($failures);
        $dominant = $top !== null && $top !== 'unknown' && $total >= $cfg['min_failures'] && $cfg['share'] <= $counts[$top] / $total ? $top : null;

        return ['failures' => $total, 'counts' => $counts, 'dominant' => $dominant];
    }

    /** §4: repeated vs new variants, suspicious speed and transfer failure. */
    private function memorization(array $evidence, array $ind): array
    {
        $cfg = $this->c('memorization');
        $reasons = [];
        $repeated = array_values(array_filter($evidence, fn (AttemptEvidence $e) => ! $e->firstTime && $e->independent()));
        $variants = array_values(array_filter($evidence, fn (AttemptEvidence $e) => $e->firstTime && ! $e->newFamily && $e->independent()));
        $avg = fn (array $items) => $items ? array_sum(array_map(fn ($e) => $e->score, $items)) / count($items) : null;

        if (count($repeated) >= $cfg['min_group'] && count($variants) >= $cfg['min_group'] && $avg($repeated) - $avg($variants) >= $cfg['gap']) {
            $reasons[] = 'gap';
        }
        $fast = array_filter($repeated, fn ($e) => $e->correct() && $e->timeRatio !== null && $e->timeRatio < $cfg['fast_ratio']);
        if (count($fast) >= $cfg['fast_min'] && count($variants) >= $cfg['fast_min'] && $avg($variants) < 0.5) {
            $reasons[] = 'fast_repeats';
        }
        if ($ind['i1']['valid'] && $ind['i1']['mean'] >= $cfg['high_precision'] && $ind['i7']['valid'] && $ind['i7']['value'] < $cfg['transfer_floor']) {
            $reasons[] = 'transfer_failure';
        }
        // Cleared by 4 consecutive correct answers on new variants.
        $streak = 0;
        foreach ($evidence as $e) {
            if (! $e->firstTime) {
                continue;
            }
            if (! $e->correct()) {
                break;
            }
            $streak++;
        }
        $cleared = $streak >= $cfg['clear_after'];

        return ['flag' => $reasons !== [] && ! $cleared, 'reasons' => $reasons, 'new_variant_streak' => $streak];
    }

    /**
     * §5 level gates. Returns each gate and whether all pass. v2.1 adds: the explanations, when there are enough
     * of them, must reach T4 ≥ 0.5; and the skill must be answered correctly at the first attempt in
     * `level_gates.formats` formats other than the practised one, when the bank offers them
     * (`$context['other_formats']`; without format data the gate does not apply).
     */
    public function gates(array $ind, array $context = []): array
    {
        $g = $this->c('level_gates');
        $t = $ind['transfer'] ?? null;
        $needFormats = min((int) ($g['formats'] ?? 0), max(0, (int) ($context['other_formats'] ?? 0)));
        $checks = [
            'precision' => $ind['i1']['valid'] && $ind['i1']['l80'] >= $g['l80'],
            'independent' => $ind['independent'] >= $g['independent'] && $ind['independent_sessions'] >= $g['sessions'],
            'consistency' => $ind['i2']['valid'] && $ind['i2']['value'] >= $g['consistency'],
            'autonomy' => $ind['i5']['valid'] && $ind['i5']['value'] >= $g['autonomy'],
            'retention' => $ind['i6']['valid'] && $ind['i6']['value'] >= $g['retention'],
            'transfer' => $ind['i7']['valid'] && $ind['i7']['value'] >= $g['transfer'],
            'no_memorization' => ! ($ind['memorization']['flag'] ?? false),
            'explanation' => ! ($t['t4']['valid'] ?? false) || $t['t4']['value'] >= (float) ($g['explanation'] ?? 0),
            'formats' => count($t['formats_transferred'] ?? []) >= $needFormats,
        ];

        return ['checks' => $checks, 'passed' => ! in_array(false, $checks, true)];
    }

    /** States: no_evidence, learning, developing, provisional, mastered, recover. */
    public function state(array $ind, string $previous): string
    {
        $s = $this->c('states');
        if (! $ind['i1']['valid']) {
            return 'no_evidence';
        }
        $lastTwo = $ind['i6']['last_two'] ?? [];
        $retentionDropped = count($lastTwo) === 2 && max($lastTwo) < $s['recover_below'];
        if (in_array($previous, ['mastered', 'recover'], true) && $retentionDropped) {
            return 'recover';
        }
        if ($ind['gates']['passed']) {
            return 'mastered';
        }
        if ($previous === 'recover') {
            return 'recover';
        }
        $l80 = $ind['i1']['l80'];

        return match (true) {
            $l80 < $s['developing'] => 'learning',
            $l80 < $s['provisional'] => 'developing',
            $ind['i2']['valid'] && $ind['i2']['value'] >= $s['provisional_consistency'] => 'provisional',
            default => 'developing',
        };
    }
}
