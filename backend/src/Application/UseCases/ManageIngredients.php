<?php

declare(strict_types=1);

namespace Application\UseCases;

use Application\Ports\IngredientRepository;
use Application\Ports\PlanRepository;
use Application\Ports\RecipeRepository;
use Application\Ports\SubstitutionGroupRepository;
use Domain\Ingredient\Ingredient;
use Domain\Ingredient\IngredientMatcher;
use Domain\Shared\InvalidOperation;

final class ManageIngredients
{
    public function __construct(
        private readonly IngredientRepository $ingredients,
        private readonly RecipeRepository $recipes,
        private readonly SubstitutionGroupRepository $groups,
        private readonly PlanRepository $plans,
    ) {}

    /** @return list<Ingredient> */
    public function all(): array
    {
        return $this->ingredients->all();
    }

    public function get(int $id): Ingredient
    {
        return $this->ingredients->get($id);
    }

    public function save(Ingredient $ingredient): Ingredient
    {
        if ($ingredient->substitutionGroupId !== null && ! $this->groups->exists($ingredient->substitutionGroupId)) {
            throw new InvalidOperation('Ersatzgruppe nicht gefunden');
        }
        $this->assertNamesFree($ingredient);
        if ($ingredient->id !== null) {
            $old = $this->ingredients->get($ingredient->id);
            // Reste und Packungen sind in der Basiseinheit gespeichert
            if ($old->primaryDimension !== $ingredient->primaryDimension && $this->isUsed($ingredient->id)) {
                throw new InvalidOperation('Dimension kann nicht geändert werden, Zutat wird verwendet');
            }
            // alle Rezeptmengen müssen weiter umrechenbar sein
            foreach ($this->itemsUsing($ingredient->id) as $item) {
                $ingredient->toBase($item->quantity);
            }
        }

        return $this->ingredients->save($ingredient);
    }

    public function delete(int $id): void
    {
        $this->ingredients->get($id);
        if ($this->isUsed($id)) {
            throw new InvalidOperation('Zutat wird in Rezepten verwendet');
        }
        foreach ($this->plans->all() as $plan) {
            foreach ($plan->entries as $entry) {
                if (in_array($id, $entry->substitutions, true)) {
                    throw new InvalidOperation('Zutat ist als Ersatz in einem Plan eingetragen');
                }
            }
        }
        $this->ingredients->delete($id);
    }

    // Name und Aliase dürfen auf keine andere Zutat zeigen.
    private function assertNamesFree(Ingredient $ingredient): void
    {
        $others = new IngredientMatcher(array_values(array_filter(
            $this->ingredients->all(),
            fn (Ingredient $other) => ! $other->sameAs($ingredient),
        )));

        foreach ([$ingredient->name, ...$ingredient->aliases] as $name) {
            $taken = $others->match($name);
            if ($taken !== null) {
                throw new InvalidOperation("{$name} gehört schon zu {$taken->name}");
            }
        }
    }

    private function isUsed(int $id): bool
    {
        return $this->itemsUsing($id) !== [];
    }

    private function itemsUsing(int $id): array
    {
        $items = [];
        foreach ($this->recipes->all() as $recipe) {
            foreach ($recipe->items as $item) {
                if ($item->ingredientId === $id) {
                    $items[] = $item;
                }
            }
        }

        return $items;
    }
}
