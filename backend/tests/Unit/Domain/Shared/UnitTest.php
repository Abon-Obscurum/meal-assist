<?php

use Domain\Shared\Dimension;
use Domain\Shared\Unit;

test('Unit speicher code toBase', function(){
    $unit = new Unit('el', Dimension::Volume, 15);
    expect($unit->code)->toBe('el')
        ->and($unit->toBase)->toBe(15.0);
});

test('toBase 0 ist ungültig', function () {
    expect(fn () => new Unit('el', Dimension::Volume, 0))
        ->toThrow(InvalidArgumentException::class);
});

test('negatives toBase ist ungültig', function () {
    expect(fn () => new Unit('el', Dimension::Volume, -1))
        ->toThrow(InvalidArgumentException::class);
});

test('base() liefert die Basiseinheit', function () {
    $unit = Unit::base(Dimension::Mass);

    expect($unit->code)->toBe('g')
        ->and($unit->dimension)->toBe(Dimension::Mass)
        ->and($unit->toBase)->toBe(1.0);
});
