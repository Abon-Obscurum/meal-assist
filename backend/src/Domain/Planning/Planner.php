<?php

declare(strict_types=1);

namespace Domain\Planning;

use DateTimeImmutable;
use Domain\Pantry\PantryItem;
use Domain\Recipe\Catalog;
use Domain\Recipe\Recipe;

// Greedy: bestes Rezept hinzufügen, Bedarf neu rechnen, wiederholen.
final class Planner
{
    private const ALTERNATIVES = 3;

    private readonly RecipeScorer $scorer;

    public function __construct(private readonly Catalog $catalog)
    {
        $this->scorer = new RecipeScorer($catalog);
    }

    /**
     * @param  list<PantryItem>  $pantry
     * @param  list<int>  $fixedRecipeIds  schon gewählte Gerichte
     * @param  list<int>  $startIngredientIds  z. B. Protein oder Rest, erstes Gericht muss eins enthalten
     * @return list<PlanSlot> nur die neu gewählten Gerichte
     */
    public function plan(
        array $pantry,
        int $count,
        int $portions,
        Weights $weights,
        DateTimeImmutable $now,
        array $fixedRecipeIds = [],
        array $startIngredientIds = [],
    ): array {
        $context = $this->contextFor($pantry, $fixedRecipeIds, $portions);
        $slots = [];
        $mustContain = $startIngredientIds;

        while (count($slots) < $count) {
            $ranked = $this->rank($context, $weights, $now, $mustContain);
            if ($ranked === []) {
                break;
            }
            $chosen = $ranked[0];
            $slots[] = new PlanSlot($chosen, array_slice($ranked, 1, self::ALTERNATIVES));
            $context->add($chosen->recipe, $portions, $chosen->substitutionMap());
            $mustContain = [];
        }

        return $slots;
    }

    /**
     * "Habe X gesehen": passende Rezepte zum aktuellen Plan.
     *
     * @return list<Suggestion>
     */
    public function suggest(
        array $pantry,
        array $ingredientIds,
        array $fixedRecipeIds,
        int $portions,
        Weights $weights,
        DateTimeImmutable $now,
        int $limit = 10,
    ): array {
        $context = $this->contextFor($pantry, $fixedRecipeIds, $portions);

        return array_slice($this->rank($context, $weights, $now, $ingredientIds), 0, $limit);
    }

    private function contextFor(array $pantry, array $recipeIds, int $portions): PlanContext
    {
        $context = new PlanContext($this->catalog, $pantry);
        foreach ($recipeIds as $id) {
            $context->add($this->catalog->recipe($id), $portions);
        }

        return $context;
    }

    /** @return list<Suggestion> absteigend nach Score */
    private function rank(PlanContext $context, Weights $weights, DateTimeImmutable $now, array $mustContain): array
    {
        $ranked = [];
        foreach ($this->catalog->dishes() as $recipe) {
            if (isset($context->recipeIds[$recipe->id]) || ! $this->containsAny($recipe, $mustContain)) {
                continue;
            }
            $ranked[] = $this->scorer->score($recipe, $context, $weights, $now);
        }
        usort($ranked, fn (Suggestion $a, Suggestion $b) => [$b->score, $a->recipe->name] <=> [$a->score, $b->recipe->name]);

        return $ranked;
    }

    private function containsAny(Recipe $recipe, array $ingredientIds): bool
    {
        if ($ingredientIds === []) {
            return true;
        }

        return array_intersect(array_keys($this->catalog->requirements($recipe, $recipe->servings)), $ingredientIds) !== [];
    }
}
