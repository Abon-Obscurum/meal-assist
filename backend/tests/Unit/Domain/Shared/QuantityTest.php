<?php

declare(strict_types=1);

use Domain\Shared\Dimension;
use Domain\Shared\IncompatibleUnits;
use Domain\Shared\Quantity;
use Domain\Shared\Unit;

function g(float $amount): Quantity
{
    return new Quantity($amount, Unit::base(Dimension::Mass));
}

function kg(float $amount): Quantity
{
    return new Quantity($amount, new Unit('kg', Dimension::Mass, 1000));
}

function el(float $amount): Quantity
{
    return new Quantity($amount, new Unit('el', Dimension::Volume, 15));
}

test('toBase rechnet in die Basiseinheit um', function () {
    $base = el(2)->toBase();

    expect($base->amount)->toBe(30.0)
        ->and($base->unit->code)->toBe('ml');
});

test('negative Menge ist ungültig', function () {
    expect(fn () => g(-1))->toThrow(InvalidArgumentException::class);
});

test('add addiert gleiche Dimension', function () {
    $sum = kg(1)->add(g(200));

    expect($sum->amount)->toBe(1200.0)
        ->and($sum->unit->code)->toBe('g');
});

test('add mit anderer Dimension wirft IncompatibleUnits', function () {
    expect(fn () => g(1)->add(el(1)))->toThrow(IncompatibleUnits::class);
});

test('subtractClamped zieht ab', function () {
    expect(kg(1)->subtractClamped(g(300))->amount)->toBe(700.0);
});

test('subtractClamped geht nie unter 0', function () {
    expect(g(100)->subtractClamped(g(300))->amount)->toBe(0.0);
});

test('subtractClamped mit anderer Dimension wirft IncompatibleUnits', function () {
    expect(fn () => g(1)->subtractClamped(el(1)))->toThrow(IncompatibleUnits::class);
});

test('multiply behält die Einheit', function () {
    $result = el(2)->multiply(3);

    expect($result->amount)->toBe(6.0)
        ->and($result->unit->code)->toBe('el');
});

test('multiply mit negativem Faktor ist ungültig', function () {
    expect(fn () => g(1)->multiply(-1))->toThrow(InvalidArgumentException::class);
});

test('isZero erkennt leere Menge', function () {
    expect(g(0)->isZero())->toBeTrue()
        ->and(g(1)->isZero())->toBeFalse();
});

test('equals vergleicht über die Basiseinheit', function () {
    expect(kg(1)->equals(g(1000)))->toBeTrue()
        ->and(kg(1)->equals(g(999)))->toBeFalse();
});

test('equals toleriert Rundungsfehler', function () {
    expect(g(0.1)->add(g(0.2))->equals(g(0.3)))->toBeTrue();
});

test('equals ist bei anderer Dimension false', function () {
    expect(g(15)->equals(el(1)))->toBeFalse();
});
