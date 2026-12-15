<?php

declare(strict_types=1);

use Domain\Ingredient\Category;
use Domain\Ingredient\Ingredient;
use Domain\Ingredient\IngredientMatcher;
use Domain\Ingredient\UnitConversion;
use Domain\Shared\Dimension;
use Domain\Shared\InvalidOperation;
use Domain\Shared\Units;

function named(int $id, string $name, array $aliases = []): Ingredient
{
    return new Ingredient($id, $name, Category::Vegetable, Dimension::Mass, aliases: $aliases);
}

test('findet über den Namen, egal wie geschrieben', function () {
    $matcher = new IngredientMatcher([named(1, 'Rote Zwiebel')]);

    expect($matcher->match('  rote   ZWIEBEL ')?->id)->toBe(1);
});

test('findet über Alias, auch mit Umlauten', function () {
    $matcher = new IngredientMatcher([named(1, 'Apfel', ['äpfel'])]);

    expect($matcher->match('Äpfel')?->id)->toBe(1);
});

test('Name schlägt Alias', function () {
    $matcher = new IngredientMatcher([named(1, 'Lauch', ['Porree']), named(2, 'Porree')]);

    expect($matcher->match('porree')?->id)->toBe(2);
});

test('unbekannt ergibt null', function () {
    expect((new IngredientMatcher([]))->match('Mango'))->toBeNull();
});

test('absorb übernimmt Namen als Alias und fehlende Umrechnungen', function () {
    $target = named(1, 'Zwiebel', ['Zwiebeln']);
    $source = new Ingredient(2, 'Speisezwiebel', Category::Vegetable, Dimension::Mass,
        [new UnitConversion(Units::get('stk'), 110)], aliases: ['zwiebeln', 'Küchenzwiebel']);

    $merged = $target->absorb($source);

    expect($merged->aliases)->toBe(['Zwiebeln', 'Speisezwiebel', 'Küchenzwiebel'])
        ->and($merged->conversions)->toHaveCount(1);
});

test('absorb verlangt gleiche Dimension', function () {
    $milk = new Ingredient(2, 'Milch', Category::Dairy, Dimension::Volume);

    expect(fn () => named(1, 'Mehl')->absorb($milk))->toThrow(InvalidOperation::class);
});
