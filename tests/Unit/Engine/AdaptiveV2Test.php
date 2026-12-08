<?php

use App\Domain\Adaptive\AdaptiveRules;
use App\Domain\Adaptive\Data\AttemptEvidence;
use App\Domain\Adaptive\MasteryIndicatorCalculator;
use App\Support\BetaDistribution;

/**
 * Builds evidence (most recent first). Each spec: [score, overrides].
 *
 * @param  list<array{0: float, 1?: array<string, mixed>}>  $specs
 * @return list<AttemptEvidence>
 */
function evidence(array $specs, int $sessions = 4, int $difficulty = 3): array
{
    $out = [];
    foreach ($specs as $i => $spec) {
        $out[] = new AttemptEvidence(...array_merge([
            'score' => (float) $spec[0], 'difficulty' => $difficulty, 'sessionId' => ($i % $sessions) + 1, 'timeRatio' => 1.0,
            'firstTime' => true, 'newFamily' => true,
        ], $spec[1] ?? []));
    }

    return $out;
}

function indicators(array $evidence, string $previous = 'no_evidence', int $difficulty = 3): array
{
    return app(MasteryIndicatorCalculator::class)->calculate($evidence, 0.3, $difficulty, $previous);
}

it('computes Beta quantiles and cdf', function () {
    expect(BetaDistribution::quantile(0.2, 5.2, 2.8))->toEqualWithDelta(0.5113, 0.001)
        ->and(BetaDistribution::cdf(0.5, 1, 1))->toEqualWithDelta(0.5, 1e-6)
        ->and(BetaDistribution::cdf(BetaDistribution::quantile(0.2, 12, 3), 12, 3))->toEqualWithDelta(0.2, 1e-4);
});

it('does not advance on 4/4 correct: insufficient evidence keeps the starting point', function () {
    $ind = indicators(evidence(array_fill(0, 4, [1.0])));
    $decision = app(AdaptiveRules::class)->decide(3, 1, $ind, 'no_evidence');

    expect($ind['state'])->toBe('no_evidence')
        ->and($decision['rule'])->toBe('A0_insufficient_evidence')
        ->and($decision['difficulty'])->toBe(3)->and($decision['level'])->toBe(1);
});

it('does not open the next level without retention evidence even with perfect accuracy', function () {
    $ind = indicators(evidence(array_fill(0, 24, [1.0]), difficulty: 5), 'provisional', 5);
    $decision = app(AdaptiveRules::class)->decide(5, 1, $ind, 'provisional');

    expect($ind['gates']['checks']['retention'])->toBeFalse()
        ->and($ind['gates']['passed'])->toBeFalse()
        ->and($ind['state'])->not->toBe('mastered')
        ->and($decision['rule'])->toBe('A7_hold')->and($decision['level'])->toBe(1);
});

it('opens the next level when every gate passes, retention and transfer included', function () {
    // With recency decay and the prior, 16 perfect answers still give L80 ≈ 0.74: the gate needs more evidence.
    $specs = array_fill(0, 24, [1.0]);
    foreach ([0, 4, 8] as $k) {
        $specs[$k] = [1.0, ['retention' => true]];
    }
    $ind = indicators(evidence($specs, difficulty: 5), 'provisional', 5);
    $decision = app(AdaptiveRules::class)->decide(5, 1, $ind, 'provisional');

    expect($ind['gates']['passed'])->toBeTrue()
        ->and($ind['state'])->toBe('mastered')
        ->and($decision['rule'])->toBe('A6_advance_level')->and($decision['level'])->toBe(2);
});

it('blocks advancement when repeated items are solved much better than new variants (memorization)', function () {
    $specs = [];
    for ($i = 0; $i < 6; $i++) {
        $specs[] = [1.0, ['firstTime' => false, 'newFamily' => false]];
        if ($i < 5) {
            $specs[] = [0.0, ['firstTime' => true, 'newFamily' => false]];
        }
    }
    $ind = indicators(evidence($specs));
    $decision = app(AdaptiveRules::class)->decide(3, 1, $ind, 'developing');

    expect($ind['memorization']['flag'])->toBeTrue()
        ->and($ind['memorization']['reasons'])->toContain('gap')
        ->and($ind['gates']['checks']['no_memorization'])->toBeFalse()
        ->and($decision['rule'])->toBe('A4_memorization_check')->and($decision['difficulty'])->toBe(3);
});

it('moves a mastered skill to recover when the last two retention probes drop below 50 %', function () {
    $specs = array_fill(0, 12, [1.0]);
    $specs[0] = [0.0, ['retention' => true]];
    $specs[3] = [0.0, ['retention' => true]];
    $specs[7] = [1.0, ['retention' => true]];
    $ind = indicators(evidence($specs), 'mastered', 4);
    $decision = app(AdaptiveRules::class)->decide(4, 2, $ind, 'mastered');

    expect($ind['state'])->toBe('recover')
        ->and($decision['rule'])->toBe('A1_recover')->and($decision['difficulty'])->toBe(3);
});

it('targets a dominant error category among recent failures', function () {
    $specs = [];
    for ($i = 0; $i < 10; $i++) {
        $specs[] = $i % 2 ? [0.0, ['errorCategory' => 'procedural']] : [1.0];
    }
    $decision = app(AdaptiveRules::class)->decide(3, 1, indicators(evidence($specs)), 'developing');

    expect($decision['rule'])->toBe('A3_targeted_error')->and($decision['targeted_category'])->toBe('procedural');
});

it('steps down after low recent accuracy spread over at least two sessions, never on a single answer', function () {
    $ind = indicators(evidence(array_merge(array_fill(0, 6, [0.0]), array_fill(0, 4, [1.0]))));
    expect(app(AdaptiveRules::class)->decide(3, 1, $ind, 'developing')['rule'])->toBe('A2_step_down');

    $single = indicators(evidence([[0.0]]));
    expect(app(AdaptiveRules::class)->decide(3, 1, $single, 'no_evidence')['rule'])->toBe('A0_insufficient_evidence');
});
