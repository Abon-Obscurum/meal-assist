<?php

declare(strict_types=1);

use Dedoc\Scramble\Generator;

beforeEach(function () {
    $this->schemas = app(Generator::class)()['components']['schemas'];
});

it('typisiert Enums und Nullables im RecipeResource', function () {
    $props = $this->schemas['RecipeResource']['properties'];

    expect($props['type']['enum'])->toBe(['dish', 'component'])
        ->and($props['keeps_days']['type'])->toBe('integer')
        ->and($props['source_url']['type'])->toBe(['string', 'null'])
        ->and($props['items']['items']['$ref'])->toBe('#/components/schemas/RecipeItemResource');
});

it('hat keine untypisierten Arrays in Resources', function () {
    foreach ($this->schemas as $name => $schema) {
        if (! str_ends_with($name, 'Resource')) {
            continue;
        }
        foreach ($schema['properties'] ?? [] as $field => $prop) {
            if (($prop['type'] ?? null) === 'array') {
                expect($prop['items'] ?? [])->not->toBeEmpty("$name.$field hat kein Item-Schema");
            }
        }
    }
});

it('beschreibt Request-Bodies für Rezepte, Zutaten und Pläne', function () {
    expect($this->schemas)->toHaveKeys(['SaveRecipeRequest', 'SaveIngredientRequest', 'SavePlanRequest']);
});
