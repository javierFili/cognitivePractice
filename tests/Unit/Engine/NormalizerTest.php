<?php

use App\Domain\Exercise\Normalizer;

it('normalizes free text: case, accents, quotes, edge punctuation and spaces', function () {
    expect(Normalizer::text('  ¿Árbol   ROJO? '))->toBe('arbol rojo')
        ->and(Normalizer::text('aren’t'))->toBe("aren't")
        ->and(Normalizer::text('■□ / □■'))->toBe('■□ / □■');
});

it('parses numbers in common formats', function (string $input, ?float $expected) {
    expect(Normalizer::number($input))->toBe($expected);
})->with([
    ['3/4', 0.75],
    ['3 / 4', 0.75],
    ['0,75', 0.75],
    ['75%', 75.0],
    ['-2', -2.0],
    ['- 2', -2.0],
    ['1 1/2', 1.5],
    ['1 4 2 5', null],
    ['abc', null],
    ['5/0', null],
]);

it('compares code ignoring whitespace but not case', function () {
    expect(Normalizer::code('i < n'))->toBe(Normalizer::code('i<n'))
        ->and(Normalizer::code('I<n'))->not->toBe(Normalizer::code('i<n'));
});
