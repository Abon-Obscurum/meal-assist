<?php

declare(strict_types=1);

namespace Application\UseCases;

use Application\Ports\PlanRepository;
use Domain\Plan\Plan;
use Domain\Planning\DayAssigner;
use Domain\Planning\DayAssignment;
use Domain\Recipe\Catalog;
use Domain\Recipe\RecipeType;
use Domain\Shared\InvalidOperation;

final class ManagePlans
{
    public function __construct(
        private readonly PlanRepository $plans,
        private readonly LoadCatalog $loadCatalog,
    ) {}

    /** @return list<Plan> */
    public function all(): array
    {
        return $this->plans->all();
    }

    public function get(int $id): Plan
    {
        return $this->plans->get($id);
    }

    // Speichert den Plan mit neu verteilten Tagen.
    public function save(Plan $plan, int $portionsPerDay): Plan
    {
        if ($plan->id !== null) {
            $this->plans->get($plan->id);
        }
        $catalog = ($this->loadCatalog)();
        foreach ($plan->entries as $entry) {
            if ($catalog->recipe($entry->recipeId)->type !== RecipeType::Dish) {
                throw new InvalidOperation('Nur Gerichte können geplant werden');
            }
            $this->assertSubstitutions($catalog, $entry->substitutions);
        }
        $entries = array_map(fn (DayAssignment $d) => $d->entry, (new DayAssigner($catalog))->assign($plan->entries, $portionsPerDay));

        return $this->plans->save(new Plan($plan->id, $plan->name, $entries, $plan->createdAt));
    }

    /** @return array<int, string> Rezept-ID => freeze|expires */
    public function hints(Plan $plan): array
    {
        $catalog = ($this->loadCatalog)();
        $hints = [];
        foreach ($plan->entries as $entry) {
            $recipe = $catalog->recipe($entry->recipeId);
            if ($entry->dayTo !== null && $entry->dayTo > $recipe->keepsDays) {
                $hints[$recipe->id] = $recipe->freezable ? 'freeze' : 'expires';
            }
        }

        return $hints;
    }

    public function delete(int $id): void
    {
        $this->plans->get($id);
        $this->plans->delete($id);
    }

    private function assertSubstitutions(Catalog $catalog, array $substitutions): void
    {
        foreach ($substitutions as $from => $to) {
            $a = $catalog->ingredient($from);
            $b = $catalog->ingredient($to);
            if ($a->substitutionGroupId === null || $a->substitutionGroupId !== $b->substitutionGroupId
                || $a->primaryDimension !== $b->primaryDimension) {
                throw new InvalidOperation("{$b->name} ist kein Ersatz für {$a->name}");
            }
        }
    }
}
