<?php

declare(strict_types=1);

namespace Application\UseCases;

use Application\Ports\PantryRepository;
use DateTimeImmutable;
use Domain\Planning\Planner;
use Domain\Planning\PlanSlot;
use Domain\Planning\Suggestion;
use Domain\Planning\Weights;

final class SuggestPlan
{
    public function __construct(
        private readonly LoadCatalog $loadCatalog,
        private readonly PantryRepository $pantry,
    ) {}

    /** @return list<PlanSlot> */
    public function week(int $count, int $portions, Weights $weights, array $fixedRecipeIds, array $startIngredientIds, DateTimeImmutable $now): array
    {
        return (new Planner(($this->loadCatalog)()))
            ->plan($this->pantry->all(), $count, $portions, $weights, $now, $fixedRecipeIds, $startIngredientIds);
    }

    /** @return list<Suggestion> */
    public function forIngredients(array $ingredientIds, array $fixedRecipeIds, int $portions, Weights $weights, DateTimeImmutable $now): array
    {
        return (new Planner(($this->loadCatalog)()))
            ->suggest($this->pantry->all(), $ingredientIds, $fixedRecipeIds, $portions, $weights, $now);
    }
}
