<?php

declare(strict_types=1);

use Domain\Ingredient\Category;
use Domain\Ingredient\Ingredient;
use Domain\Pantry\PantryItem;
use Domain\Plan\PlannedRecipe;
use Domain\Planning\DayAssigner;
use Domain\Planning\Planner;
use Domain\Planning\Weights;
use Domain\Recipe\Catalog;
use Domain\Recipe\Recipe;
use Domain\Recipe\RecipeItem;
use Domain\Recipe\RecipeType;
use Domain\Recipe\Role;
use Domain\Shared\Dimension;
use Domain\Shared\InvalidOperation;
use Domain\Shared\Quantity;
use Domain\Shared\Units;
use Domain\Shopping\ShoppingListBuilder;

// Zutaten: 1 Huhn, 2 Pute (gleiche Gruppe), 3 Brokkoli, 4 Salz (Staple), 5 Rind, 6 Reis, 7 Paprika
function catalog(): Catalog
{
    $mass = fn (int $id, string $name, ...$extra) => new Ingredient($id, $name, Category::Other, Dimension::Mass, ...$extra);
    $item = fn (int $id, float $g, Role $role) => RecipeItem::ingredient($id, new Quantity($g, Units::get('g')), $role);
    $dish = fn (int $id, string $name, array $items, ...$extra) => new Recipe($id, $name, RecipeType::Dish, 2, $items, ...$extra);

    return new Catalog(
        [
            $mass(1, 'Huhn', substitutionGroupId: 1, packageSize: 500),
            $mass(2, 'Pute', substitutionGroupId: 1),
            $mass(3, 'Brokkoli', packageSize: 500),
            $mass(4, 'Salz', isStaple: true),
            $mass(5, 'Rind'),
            $mass(6, 'Reis'),
            $mass(7, 'Paprika'),
        ],
        [
            new Recipe(100, 'Reis gekocht', RecipeType::Component, 4, [$item(6, 300, Role::Carb)]),
            $dish(1, 'Huhn Brokkoli', [$item(1, 300, Role::Protein), $item(3, 300, Role::Veg), $item(4, 5, Role::Other), RecipeItem::component(100, 2, Role::Carb)], keepsDays: 3),
            $dish(2, 'Pute Brokkoli', [$item(2, 300, Role::Protein), $item(3, 200, Role::Veg)], keepsDays: 2),
            $dish(3, 'Rind Paprika', [$item(5, 300, Role::Protein), $item(7, 300, Role::Veg)], keepsDays: 4, freezable: true),
        ],
    );
}

function planDate(): DateTimeImmutable
{
    return new DateTimeImmutable('2026-11-30');
}

test('Bausteine werden anteilig aufgelöst', function () {
    $c = catalog();

    // 4 Portionen = doppeltes Rezept, 4 von 4 Reisportionen
    expect($c->requirements($c->recipe(1), 4))->toEqual([1 => 600.0, 3 => 600.0, 4 => 10.0, 6 => 300.0]);
});

test('Zyklus in Bausteinen wird erkannt', function () {
    $a = new Recipe(1, 'A', RecipeType::Component, 1, [RecipeItem::component(2, 1)]);
    $b = new Recipe(2, 'B', RecipeType::Component, 1, [RecipeItem::component(1, 1)]);
    $c = new Catalog([], [$a, $b]);

    expect(fn () => $c->requirements($a, 1))->toThrow(InvalidOperation::class);
});

test('Kochen mittelt die Bewertung', function () {
    $recipe = catalog()->recipe(1)->cooked(planDate(), 4)->cooked(planDate(), null)->cooked(planDate(), 5);

    expect($recipe->ratingAvg)->toBe(4.5)->and($recipe->timesCooked)->toBe(3)->and($recipe->name)->toBe('Huhn Brokkoli');
});

test('Planer kombiniert gleiches Protein und gemeinsamen Einkauf', function () {
    $slots = (new Planner(catalog()))->plan([], 2, 2, new Weights, planDate(), fixedRecipeIds: [1]);

    expect($slots[0]->chosen->recipe->name)->toBe('Pute Brokkoli')
        ->and($slots[0]->chosen->breakdown['protein'])->toBe(1.0)
        ->and($slots[0]->alternatives[0]->recipe->name)->toBe('Rind Paprika');
});

test('Planer schlägt Ersatz vor, der einen Einkauf spart', function () {
    $slot = (new Planner(catalog()))->plan([], 1, 2, new Weights, planDate(), fixedRecipeIds: [1])[0];

    expect($slot->chosen->substitutionMap())->toBe([2 => 1]);
});

test('Start-Zutat bestimmt das erste Gericht', function () {
    $slots = (new Planner(catalog()))->plan([], 3, 2, new Weights, planDate(), startIngredientIds: [5]);

    expect($slots[0]->chosen->recipe->name)->toBe('Rind Paprika')->and($slots)->toHaveCount(3);
});

test('Reste im Vorrat werden bevorzugt', function () {
    $result = (new Planner(catalog()))->suggest([new PantryItem(7, 300)], [], [], 2, new Weights, planDate());

    expect($result[0]->recipe->name)->toBe('Rind Paprika')
        ->and($result[0]->breakdown['leftovers'])->toBeGreaterThan(0.0);
});

test('Einkaufsliste rundet auf Packungen und ignoriert Staples und Vorrat', function () {
    $items = (new ShoppingListBuilder)->build(catalog(), [new PlannedRecipe(1, 2)], [new PantryItem(6, 500)]);

    expect(array_column($items, 'name'))->toBe(['Brokkoli', 'Huhn'])
        ->and($items[1]->needed)->toBe(300.0)
        ->and($items[1]->toBuy)->toBe(500.0);
});

test('Einkaufsliste nutzt bestätigten Ersatz', function () {
    $items = (new ShoppingListBuilder)->build(catalog(), [new PlannedRecipe(2, 2, substitutions: [2 => 1])], []);

    expect(array_column($items, 'name'))->toContain('Huhn')->not->toContain('Pute');
});

test('kurz Haltbares kommt zuerst, Überschreitung gibt Hinweis', function () {
    $days = (new DayAssigner(catalog()))->assign([
        new PlannedRecipe(3, 4), new PlannedRecipe(1, 2), new PlannedRecipe(2, 2),
    ]);

    expect(array_map(fn ($d) => [$d->entry->recipeId, $d->entry->dayFrom, $d->entry->dayTo, $d->hint], $days))->toBe([
        [2, 1, 2, null],
        [1, 3, 4, 'expires'],
        [3, 5, 8, 'freeze'],
    ]);
});
