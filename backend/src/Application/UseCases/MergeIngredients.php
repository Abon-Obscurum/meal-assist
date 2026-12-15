<?php

declare(strict_types=1);

namespace Application\UseCases;

use Application\Ports\IngredientMerger;
use Application\Ports\IngredientRepository;
use Application\Ports\RecipeRepository;
use Domain\Ingredient\Ingredient;

final class MergeIngredients
{
    public function __construct(
        private readonly IngredientRepository $ingredients,
        private readonly RecipeRepository $recipes,
        private readonly IngredientMerger $merger,
    ) {}

    public function merge(int $targetId, int $sourceId): Ingredient
    {
        $merged = $this->ingredients->get($targetId)->absorb($this->ingredients->get($sourceId));

        // Rezeptmengen der Quelle müssen umrechenbar bleiben
        foreach ($this->recipes->all() as $recipe) {
            foreach ($recipe->items as $item) {
                if ($item->ingredientId === $sourceId) {
                    $merged->toBase($item->quantity);
                }
            }
        }

        return $this->merger->merge($merged, $sourceId);
    }
}
