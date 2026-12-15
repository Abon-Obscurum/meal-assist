<?php

declare(strict_types=1);

use Domain\Ingredient\Category;
use Domain\Ingredient\Ingredient;
use Domain\Ingredient\UnitConversion;
use Domain\Shared\Dimension;
use Domain\Shared\IncompatibleUnits;
use Domain\Shared\Quantity;
use Domain\Shared\Units;

function onion(): Ingredient
{
    return new Ingredient(1, 'Zwiebel', Category::Vegetable, Dimension::Mass, [
        new UnitConversion(Units::get('stk'), 110),
        new UnitConversion(Units::get('el'), 9),
    ]);
}

test('gleiche Dimension wird direkt umgerechnet', function () {
    expect(onion()->toBase(new Quantity(2, Units::get('kg')))->amount)->toBe(2000.0);
});

test('zutatenspezifische Umrechnung', function () {
    $base = onion()->toBase(new Quantity(2, Units::get('stk')));

    expect($base->amount)->toBe(220.0)->and($base->unit->code)->toBe('g');
});

test('tl nutzt die el-Umrechnung anteilig', function () {
    expect(onion()->toBase(new Quantity(3, Units::get('tl')))->amount)->toBe(9.0);
});

test('fehlende Umrechnung wirft IncompatibleUnits', function () {
    $flour = new Ingredient(2, 'Mehl', Category::Grain, Dimension::Mass);

    expect(fn () => $flour->toBase(new Quantity(1, Units::get('stk'))))->toThrow(IncompatibleUnits::class);
});

test('Stückzutat wird für Anteile in Gramm geschätzt', function () {
    $egg = new Ingredient(3, 'Ei', Category::Egg, Dimension::Count, [new UnitConversion(Units::get('g'), 1 / 60)]);

    expect($egg->approximateGrams(2))->toEqualWithDelta(120.0, 0.001);
});

test('leerer Name ist ungültig', function () {
    expect(fn () => new Ingredient(null, ' ', Category::Other, Dimension::Mass))->toThrow(InvalidArgumentException::class);
});
