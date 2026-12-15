<?php

declare(strict_types=1);

namespace Application\UseCases;

use Application\Ports\IngredientRepository;
use Application\Ports\RecipeRepository;
use Domain\Recipe\Catalog;
use Domain\Recipe\Recipe;
use Domain\Recipe\RecipeType;
use Domain\Shared\InvalidOperation;

final class ManageRecipes
{
    public function __construct(
        private readonly IngredientRepository $ingredients,
        private readonly RecipeRepository $recipes,
    ) {}

    /** @return list<Recipe> */
    public function all(): array
    {
        return $this->recipes->all();
    }

    public function get(int $id): Recipe
    {
        return $this->recipes->get($id);
    }

    public function save(Recipe $recipe): Recipe
    {
        if ($recipe->id !== null) {
            $old = $this->recipes->get($recipe->id);
            $recipe = $recipe->withStatsOf($old);
            if ($old->type !== $recipe->type && ($this->usedAsComponent($old->id) || $this->recipes->isPlanned($old->id))) {
                throw new InvalidOperation('Typ kann nicht geändert werden, Rezept wird verwendet');
            }
        }

        // Probe-Auflösung prüft Referenzen, Einheiten und Zyklen
        $others = array_filter($this->recipes->all(), fn (Recipe $r) => $r->id !== $recipe->id);
        $catalog = new Catalog($this->ingredients->all(), [...$others, $recipe]);
        foreach ($recipe->items as $item) {
            if ($item->isComponent()) {
                if ($item->componentId === $recipe->id) {
                    throw new InvalidOperation('Rezept kann sich nicht selbst enthalten');
                }
                if ($catalog->recipe($item->componentId)->type !== RecipeType::Component) {
                    throw new InvalidOperation('Nur Bausteine können eingebunden werden');
                }
            } else {
                $catalog->ingredient($item->ingredientId)->toBase($item->quantity);
            }
        }
        $catalog->requirements($recipe, $recipe->servings);

        return $this->recipes->save($recipe);
    }

    public function delete(int $id): void
    {
        $this->recipes->get($id);
        if ($this->usedAsComponent($id) || $this->recipes->isPlanned($id)) {
            throw new InvalidOperation('Rezept wird in Plänen oder anderen Rezepten verwendet');
        }
        $this->recipes->delete($id);
    }

    private function usedAsComponent(int $id): bool
    {
        foreach ($this->recipes->all() as $recipe) {
            foreach ($recipe->items as $item) {
                if ($item->componentId === $id) {
                    return true;
                }
            }
        }

        return false;
    }
}
