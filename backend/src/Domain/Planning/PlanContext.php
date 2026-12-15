<?php

declare(strict_types=1);

namespace Domain\Planning;

use Domain\Pantry\PantryItem;
use Domain\Recipe\Catalog;
use Domain\Recipe\Recipe;
use Domain\Recipe\Role;

// Zustand des bisherigen Sets S: was ist da, was bleibt übrig.
final class PlanContext
{
    /** @var array<int, true> Zutaten, die schon in S oder im Vorrat sind */
    public array $available = [];

    /** @var array<int, float> verbrauchbare Reste */
    public array $leftovers = [];

    /** @var array<int, true> */
    public array $basics = [];

    /** @var array<string, true> */
    public array $proteins = [];

    /** @var array<string, true> */
    public array $sauces = [];

    /** @var array<int, true> */
    public array $components = [];

    /** @var array<int, true> */
    public array $recipeIds = [];

    /** @param list<PantryItem> $pantry */
    public function __construct(private readonly Catalog $catalog, array $pantry = [])
    {
        foreach ($pantry as $item) {
            if ($item->isBasic()) {
                $this->basics[$item->ingredientId] = true;

                continue;
            }
            $this->available[$item->ingredientId] = true;
            $this->leftovers[$item->ingredientId] = $item->amount;
        }
    }

    // Staples und Basics zählen nie.
    public function ignores(int $ingredientId): bool
    {
        return isset($this->basics[$ingredientId]) || $this->catalog->ingredient($ingredientId)->isStaple;
    }

    // Protein zählt über die Ersatzgruppe, sonst über die Zutat.
    public function proteinKey(int $ingredientId): string
    {
        $group = $this->catalog->ingredient($ingredientId)->substitutionGroupId;

        return $group === null ? "i{$ingredientId}" : "g{$group}";
    }

    /** @return list<string> */
    public function proteinKeys(Recipe $recipe): array
    {
        $keys = [];
        foreach ($this->catalog->resolve($recipe, $recipe->servings) as $line) {
            if ($line['role'] === Role::Protein) {
                $keys[] = $this->proteinKey($line['ingredientId']);
            }
        }

        return array_values(array_unique($keys));
    }

    /** @return list<string> Saucen-Zutaten und Saucen-Bausteine */
    public function sauceKeys(Recipe $recipe): array
    {
        $keys = [];
        foreach ($recipe->items as $item) {
            if ($item->role === Role::Sauce) {
                $keys[] = $item->isComponent() ? "c{$item->componentId}" : "i{$item->ingredientId}";
            }
        }

        return $keys;
    }

    /** @param array<int, int> $substitutions */
    public function add(Recipe $recipe, int $portions, array $substitutions = []): void
    {
        $this->recipeIds[$recipe->id] = true;

        foreach ($this->catalog->requirements($recipe, $portions) as $id => $amount) {
            $id = $substitutions[$id] ?? $id;
            if ($this->ignores($id)) {
                continue;
            }
            $this->available[$id] = true;
            $this->consume($id, $amount);
        }

        foreach ($this->proteinKeys($recipe) as $key) {
            $this->proteins[$key] = true;
        }
        foreach ($this->sauceKeys($recipe) as $key) {
            $this->sauces[$key] = true;
        }
        foreach ($recipe->items as $item) {
            if ($item->isComponent()) {
                $this->components[$item->componentId] = true;
            }
        }
    }

    // Erst Reste verbrauchen, dann Packungen kaufen; der Überschuss wird neuer Rest.
    private function consume(int $id, float $amount): void
    {
        $left = $this->leftovers[$id] ?? 0.0;
        $missing = $amount - $left;
        $size = $this->catalog->ingredient($id)->packageSize;

        if ($missing <= 0) {
            $this->leftovers[$id] = -$missing;
        } else {
            $this->leftovers[$id] = $size === null ? 0.0 : ceil($missing / $size - 1e-9) * $size - $missing;
        }
    }
}
