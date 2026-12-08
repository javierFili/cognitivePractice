<?php

use App\Domain\Adaptive\AdaptiveRules;
use App\Domain\Adaptive\Data\AttemptEvidence;
use App\Domain\Adaptive\MasteryIndicatorCalculator;
use App\Domain\Adaptive\TransferProfileCalculator;
use App\Domain\Exercise\ExerciseFormat;
use App\Domain\Exercise\ExplanationScorer;
use App\Models\ExerciseVersion;

/**
 * adaptive-v2.1 (GENERAL_COGNITIVE_TRANSFER.md): transfer profile T1–T5, format gates, rule A8, secondary weights.
 * Specs are given oldest first here (easier to read) and reversed to the calculator's most-recent-first order.
 *
 * @param  list<array{0: float, 1?: array<string, mixed>}>  $chronological
 * @return list<AttemptEvidence>
 */
function tev(array $chronological, int $sessions = 4): array
{
    $out = [];
    foreach ($chronological as $i => $spec) {
        $out[] = new AttemptEvidence(...array_merge([
            'score' => (float) $spec[0], 'difficulty' => 3, 'sessionId' => ($i % $sessions) + 1, 'timeRatio' => 1.0,
            'firstTime' => true, 'newFamily' => false, 'format' => 'sequence',
        ], $spec[1] ?? []));
    }

    return array_reverse($out);
}

it('computes T1–T5 and the familiarity and transfer gaps', function () {
    $specs = [];
    for ($i = 0; $i < 8; $i++) {
        $specs[] = [1.0, ['newFormat' => $i < 3]];         // practised format: new items, then known
    }
    for ($i = 0; $i < 6; $i++) {
        $specs[] = [1.0, ['firstTime' => false]];          // repeats (T1)
    }
    foreach (['scenario', 'table', 'case'] as $f) {
        $specs[] = [0.0, ['format' => $f, 'newFormat' => true]]; // other formats, failed (T5)
    }
    $specs[] = [1.0, ['explanationScore' => 2]];
    $specs[] = [1.0, ['explanationScore' => 1]];
    $specs[] = [1.0, ['explanationScore' => 1]];

    $t = (new TransferProfileCalculator)->calculate(tev($specs));

    expect($t['main_format'])->toBe('sequence')
        ->and($t['t1']['valid'])->toBeTrue()->and($t['t1']['value'])->toBe(1.0)
        ->and($t['t2']['valid'])->toBeTrue()->and($t['t2']['value'])->toBe(1.0)
        ->and($t['t5']['valid'])->toBeTrue()->and($t['t5']['value'])->toBe(0.0)
        ->and($t['transfer_gap'])->toBe(1.0)
        ->and($t['t4']['value'])->toEqualWithDelta(0.6667, 0.001)
        ->and($t['formats_transferred'])->toBe([]);
});

it('reports components without enough evidence as invalid, never as 0', function () {
    $t = (new TransferProfileCalculator)->calculate(tev([[1.0], [0.0]]));

    expect($t['t2']['value'])->toBeNull()->and($t['t2']['valid'])->toBeFalse()
        ->and($t['t5']['value'])->toBeNull()->and($t['transfer_gap'])->toBeNull();
});

it('does not open the next level with success in a single format when the bank offers others', function () {
    $specs = array_fill(0, 24, [1.0]);
    foreach ([0, 4, 8] as $k) {
        $specs[$k] = [1.0, ['retention' => true]];
    }
    $evidence = tev(array_map(fn ($s) => [$s[0], ($s[1] ?? []) + ['difficulty' => 5]], $specs));
    $calc = app(MasteryIndicatorCalculator::class);

    $withoutFormats = $calc->calculate($evidence, 0.3, 5, 'provisional', ['other_formats' => 0]);
    $withFormats = $calc->calculate($evidence, 0.3, 5, 'provisional', ['other_formats' => 3]);

    expect($withoutFormats['gates']['checks']['formats'])->toBeTrue()
        ->and($withFormats['gates']['checks']['formats'])->toBeFalse()
        ->and($withFormats['gates']['passed'])->toBeFalse();
});

it('passes the formats gate after first-attempt success in two other formats', function () {
    $specs = array_fill(0, 20, [1.0]);
    $specs[] = [1.0, ['format' => 'scenario', 'newFormat' => true]];
    $specs[] = [1.0, ['format' => 'table', 'newFormat' => true]];
    $ind = app(MasteryIndicatorCalculator::class)->calculate(tev($specs), 0.3, 3, 'developing', ['other_formats' => 3]);

    expect($ind['transfer']['formats_transferred'])->toBe(['scenario', 'table'])
        ->and($ind['gates']['checks']['formats'])->toBeTrue();
});

it('requires T4 ≥ 0.5 only when explanations are valid', function () {
    $specs = array_fill(0, 10, [1.0]);
    $ok = app(MasteryIndicatorCalculator::class)->calculate(tev($specs), 0.3, 3);
    $poor = app(MasteryIndicatorCalculator::class)->calculate(tev(array_merge($specs, array_fill(0, 3, [1.0, ['explanationScore' => 0]]))), 0.3, 3);

    expect($ok['gates']['checks']['explanation'])->toBeTrue()
        ->and($poor['gates']['checks']['explanation'])->toBeFalse();
});

it('applies A8 vary_format instead of raising the difficulty when the transfer gap is large', function () {
    $specs = [];
    foreach (['scenario', 'table', 'case'] as $f) {
        $specs[] = [0.0, ['format' => $f, 'newFormat' => true]];
    }
    $specs = array_merge($specs, array_fill(0, 12, [1.0]));
    $ind = app(MasteryIndicatorCalculator::class)->calculate(tev($specs), 0.3, 3, 'developing');
    $decision = app(AdaptiveRules::class)->decide(3, 1, $ind, 'developing');

    expect($ind['transfer']['transfer_gap'])->toBeGreaterThanOrEqual(0.3)
        ->and($decision['rule'])->toBe('A8_vary_format')
        ->and($decision['difficulty'])->toBe(3);
});

it('gives no format decisions without format data (same behaviour as adaptive-v2)', function () {
    $specs = array_map(fn ($s) => [$s[0], ['format' => null]], array_fill(0, 12, [1.0]));
    $ind = app(MasteryIndicatorCalculator::class)->calculate(tev($specs), 0.3, 3, 'developing', ['other_formats' => 0]);

    expect($ind['transfer']['transfer_gap'])->toBeNull()
        ->and($ind['gates']['checks']['formats'])->toBeTrue()
        ->and($ind['gates']['checks']['explanation'])->toBeTrue();
});

it('weighs secondary-skill evidence at 0.4 in I1 and nowhere else', function () {
    $base = array_fill(0, 6, [0.5]);
    $calc = app(MasteryIndicatorCalculator::class);
    $primary = $calc->calculate(tev(array_merge($base, array_fill(0, 6, [1.0])), 6), 0.3, 3);
    $secondary = $calc->calculate(tev(array_merge($base, array_fill(0, 6, [1.0, ['weight' => 0.4]])), 6), 0.3, 3);
    $none = $calc->calculate(tev($base, 6), 0.3, 3);

    expect($secondary['i1']['mean'])->toBeGreaterThan($none['i1']['mean'])
        ->and($secondary['i1']['mean'])->toBeLessThan($primary['i1']['mean'])
        ->and($secondary['i1']['n'])->toBe(6)
        ->and($secondary['secondary'])->toBe(6)
        ->and($secondary['i5']['n'])->toBe(6);
});

it('infers the format of existing content from type and topic', function () {
    expect(ExerciseFormat::infer('logic_grid', 'logic.combined'))->toBe(ExerciseFormat::Constraints)
        ->and(ExerciseFormat::infer('single_choice', 'logic.deduction'))->toBe(ExerciseFormat::Scenario)
        ->and(ExerciseFormat::infer('true_false', 'logic.truth_tables'))->toBe(ExerciseFormat::Table)
        ->and(ExerciseFormat::infer('numeric', 'info.charts'))->toBe(ExerciseFormat::Chart)
        ->and(ExerciseFormat::infer('pattern_recognition', 'abs.matrices'))->toBe(ExerciseFormat::Matrix)
        ->and(ExerciseFormat::infer('sequence_completion', 'abs.number_patterns'))->toBe(ExerciseFormat::Sequence)
        ->and(ExerciseFormat::infer('code_tracing', 'comp.loops'))->toBe(ExerciseFormat::Code)
        ->and(ExerciseFormat::infer('text_answer', 'ct.argumentation', ['open' => true]))->toBe(ExerciseFormat::Explanation)
        ->and(ExerciseFormat::infer('single_choice', 'design.scenarios'))->toBe(ExerciseFormat::CaseStudy);
});

it('scores the one-sentence explanation with a deterministic 0–2 rubric', function () {
    $version = new ExerciseVersion([
        'explanation' => 'Como todos los gatos son mamíferos y Tom es un gato, Tom es mamífero.',
        'solution_steps' => ['Identifica la premisa general: todos los gatos son mamíferos.', 'Aplica la premisa al caso particular de Tom.'],
    ]);
    $scorer = new ExplanationScorer;

    expect($scorer->score(null, $version))->toBeNull()
        ->and($scorer->score('no sé', $version))->toBe(0)
        ->and($scorer->score('Me parece la opción más bonita de todas', $version))->toBe(0)
        ->and($scorer->score('Porque Tom es un gato y los gatos son mamíferos', $version))->toBe(2)
        ->and($scorer->score('Elegí la primera porque sí me lo parece', $version))->toBe(1);
});
