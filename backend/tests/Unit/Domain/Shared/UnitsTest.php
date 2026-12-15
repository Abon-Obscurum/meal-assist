<?php

declare(strict_types=1);

use Domain\Shared\Dimension;
use Domain\Shared\Quantity;
use Domain\Shared\Units;

test('get liefert die Einheit zum Code', function (string $code, Dimension $dimension, float $toBase) {
    $unit = Units::get($code);

    expect($unit->code)->toBe($code)
        ->and($unit->dimension)->toBe($dimension)
        ->and($unit->toBase)->toBe($toBase);
})->with([
    ['g', Dimension::Mass, 1.0],
    ['kg', Dimension::Mass, 1000.0],
    ['prise', Dimension::Mass, 0.5],
    ['ml', Dimension::Volume, 1.0],
    ['l', Dimension::Volume, 1000.0],
    ['tl', Dimension::Volume, 5.0],
    ['el', Dimension::Volume, 15.0],
    ['tasse', Dimension::Volume, 250.0],
    ['stk', Dimension::Count, 1.0],
]);

test('unbekannter Code wirft Exception', function () {
    expect(fn () => Units::get('xyz'))->toThrow(InvalidArgumentException::class);
});

test('Einheit funktioniert mit Quantity', function () {
    $base = (new Quantity(2, Units::get('el')))->toBase();

    expect($base->amount)->toBe(30.0)
        ->and($base->unit->code)->toBe('ml');
});
