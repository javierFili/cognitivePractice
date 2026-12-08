<?php

use App\Domain\Adaptive\Data\EvidenceItem;
use App\Domain\Adaptive\DifficultySelector;
use App\Domain\Adaptive\ReviewScheduler;
use App\Domain\Adaptive\SkillMasteryCalculator;
use App\Support\SeededRandom;
use Tests\TestCase;

function calc(): SkillMasteryCalculator
{
    return new SkillMasteryCalculator((require __DIR__.'/../../../config/adaptive.php')['v1']);
}

function selector(): DifficultySelector
{
    return new DifficultySelector((require __DIR__.'/../../../config/adaptive.php')['v1']);
}

it('returns the prior when there is no evidence', function () {
    $e = calc()->calculate([], 0.42, 1);
    expect($e->mastery)->toBe(0.42)->and($e->evidence)->toBe(0)->and($e->accuracyRecent)->toBeNull();
});

it('moves mastery toward the evidence but a single answer does not dominate the prior', function () {
    $one = calc()->calculate([new EvidenceItem(1.0, 1, sessionId: 1)], 0.30, 1);
    expect($one->mastery)->toBeGreaterThan(0.30)->toBeLessThan(0.55);

    $many = calc()->calculate(array_fill(0, 20, new EvidenceItem(1.0, 1, sessionId: 1)), 0.30, 1);
    expect($many->mastery)->toBeGreaterThan(0.80);
});

it('penalizes hints and revealed solutions', function () {
    $clean = calc()->calculate(array_fill(0, 8, new EvidenceItem(1.0, 2, sessionId: 1)), 0.3, 2);
    $hinted = calc()->calculate(array_fill(0, 8, new EvidenceItem(1.0, 2, hintsUsed: 2, sessionId: 1)), 0.3, 2);
    $revealed = calc()->calculate(array_fill(0, 8, new EvidenceItem(1.0, 2, revealed: true, sessionId: 1)), 0.3, 2);

    expect($hinted->mastery)->toBeLessThan($clean->mastery)
        ->and($revealed->mastery)->toBeLessThan($clean->mastery)
        ->and($hinted->hintRate)->toBe(1.0);
});

it('keeps mastery within [0,1] with extreme inputs', function () {
    $low = calc()->calculate(array_fill(0, 30, new EvidenceItem(0.0, 5, sessionId: 1)), 0.0, 5);
    $high = calc()->calculate(array_fill(0, 30, new EvidenceItem(1.0, 5, sessionId: 1)), 1.0, 5);
    expect($low->mastery)->toBeGreaterThanOrEqual(0.0)->and($high->mastery)->toBeLessThanOrEqual(1.0);
});

it('does not change difficulty with insufficient evidence (R0)', function () {
    $e = calc()->calculate(array_fill(0, 3, new EvidenceItem(1.0, 1, sessionId: 1)), 0.3, 1);
    expect(selector()->decide(1, $e)['rule'])->toBe('R0_insufficient_evidence');
});

it('advances only with mastery, sessions, few hints and transfer (R1)', function () {
    $items = [];
    foreach (range(1, 12) as $i) {
        $items[] = new EvidenceItem(1.0, 2, sessionId: $i <= 6 ? 1 : 2);
    }
    $e = calc()->calculate($items, 0.5, 2);
    expect(selector()->decide(2, $e))->toMatchArray(['rule' => 'R1_advance', 'difficulty' => 3]);

    // Same evidence in a single session must hold.
    $single = calc()->calculate(array_map(fn ($i) => new EvidenceItem(1.0, 2, sessionId: 1), range(1, 12)), 0.5, 2);
    expect(selector()->decide(2, $single)['rule'])->toBe('R3_hold');
});

it('steps down after sustained low accuracy across sessions (R2) and never below 1', function () {
    $items = array_map(fn ($i) => new EvidenceItem(0.0, 3, sessionId: $i % 2 + 1), range(1, 8));
    $e = calc()->calculate($items, 0.3, 3);
    expect(selector()->decide(3, $e))->toMatchArray(['rule' => 'R2_step_down', 'difficulty' => 2]);

    $min = calc()->calculate(array_map(fn ($i) => new EvidenceItem(0.0, 1, sessionId: $i % 2 + 1), range(1, 8)), 0.3, 1);
    expect(selector()->decide(1, $min)['difficulty'])->toBe(1);
});

it('schedules reviews with growing intervals and resets on failure', function () {
    $s = new ReviewScheduler;
    config(['adaptive.review' => ['pass_quality' => 0.6, 'min_ease' => 1.3, 'max_ease' => 2.8, 'initial_ease' => 2.3]]);
    $r1 = $s->next(0, 2.3, 0, 1.0);
    $r2 = $s->next($r1['interval'], $r1['ease'], $r1['repetitions'], 1.0);
    $r3 = $s->next($r2['interval'], $r2['ease'], $r2['repetitions'], 1.0);
    expect([$r1['interval'], $r2['interval']])->toBe([1, 3])->and($r3['interval'])->toBeGreaterThan(3);

    $fail = $s->next($r3['interval'], $r3['ease'], $r3['repetitions'], 0.2);
    expect($fail)->toMatchArray(['interval' => 1, 'repetitions' => 0])->and($fail['ease'])->toBeLessThan($r3['ease']);
})->uses(TestCase::class);

it('produces the same random stream for the same seed', function () {
    $a = new SeededRandom('abc');
    $b = new SeededRandom('abc');
    $c = new SeededRandom('abd');
    $sa = array_map(fn () => $a->int(1, 1000), range(1, 20));
    $sb = array_map(fn () => $b->int(1, 1000), range(1, 20));
    $sc = array_map(fn () => $c->int(1, 1000), range(1, 20));
    expect($sa)->toBe($sb)->and($sa)->not->toBe($sc);
});
