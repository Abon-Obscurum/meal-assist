<?php

declare(strict_types=1);

namespace Domain\Recipe;

use Domain\Ingredient\Ingredient;
use Domain\Shared\InvalidOperation;
use Domain\Shared\NotFound;

// Alle Zutaten und Rezepte im Speicher, löst Bausteine auf.
final class Catalog
{
    /** @var array<int, Ingredient> */
    private array $ingredients = [];

    /** @var array<int, Recipe> */
    private array $recipes = [];

    /**
     * @param  iterable<Ingredient>  $ingredients
     * @param  iterable<Recipe>  $recipes
     */
    public function __construct(iterable $ingredients, iterable $recipes)
    {
        foreach ($ingredients as $ingredient) {
            $this->ingredients[$ingredient->id] = $ingredient;
        }
        foreach ($recipes as $recipe) {
            $this->recipes[$recipe->id] = $recipe;
        }
    }

    public function ingredient(int $id): Ingredient
    {
        return $this->ingredients[$id] ?? throw new NotFound("Zutat {$id} nicht gefunden");
    }

    public function recipe(int $id): Recipe
    {
        return $this->recipes[$id] ?? throw new NotFound("Rezept {$id} nicht gefunden");
    }

    /** @return list<Recipe> */
    public function dishes(): array
    {
        return array_values(array_filter($this->recipes, fn (Recipe $r) => $r->type === RecipeType::Dish));
    }

    /** @return list<Ingredient> */
    public function groupMembers(int $groupId): array
    {
        return array_values(array_filter($this->ingredients, fn (Ingredient $i) => $i->substitutionGroupId === $groupId));
    }

    /**
     * Alle Zutaten eines Rezepts inklusive Bausteine, skaliert auf $portions.
     *
     * @return list<array{ingredientId: int, amount: float, role: Role}>
     */
    public function resolve(Recipe $recipe, float $portions, array $visited = []): array
    {
        if (in_array($recipe->id, $visited, true)) {
            throw new InvalidOperation("Zyklus in Bausteinen ({$recipe->name})");
        }
        $visited[] = $recipe->id;
        $factor = $portions / $recipe->servings;
        $lines = [];

        foreach ($recipe->items as $item) {
            if ($item->optional) {
                continue;
            }
            if ($item->isComponent()) {
                $component = $this->recipe($item->componentId);
                array_push($lines, ...$this->resolve($component, $item->quantity->amount * $factor, $visited));

                continue;
            }
            $ingredient = $this->ingredient($item->ingredientId);
            $lines[] = [
                'ingredientId' => $item->ingredientId,
                'amount' => $ingredient->toBase($item->quantity)->amount * $factor,
                'role' => $item->role,
            ];
        }

        return $lines;
    }

    /** @return array<int, float> Zutat-ID => Menge in Basiseinheit */
    public function requirements(Recipe $recipe, float $portions): array
    {
        $totals = [];
        foreach ($this->resolve($recipe, $portions) as $line) {
            $totals[$line['ingredientId']] = ($totals[$line['ingredientId']] ?? 0) + $line['amount'];
        }

        return $totals;
    }
}
