<?php

declare(strict_types=1);

namespace Domain\Shopping;

use Domain\Pantry\PantryItem;
use Domain\Plan\PlannedRecipe;
use Domain\Recipe\Catalog;

final class ShoppingListBuilder
{
    /**
     * @param  list<PlannedRecipe>  $entries
     * @param  list<PantryItem>  $pantry
     * @return list<ShoppingItem>
     */
    public function build(Catalog $catalog, array $entries, array $pantry): array
    {
        $needed = [];
        foreach ($entries as $entry) {
            $requirements = $catalog->requirements($catalog->recipe($entry->recipeId), $entry->portions);
            foreach ($requirements as $id => $amount) {
                $id = $entry->substitutions[$id] ?? $id;
                $needed[$id] = ($needed[$id] ?? 0) + $amount;
            }
        }

        $stock = [];
        foreach ($pantry as $item) {
            $stock[$item->ingredientId] = $item;
        }

        $items = [];
        foreach ($needed as $id => $amount) {
            $ingredient = $catalog->ingredient($id);
            $inPantry = $stock[$id] ?? null;
            if ($ingredient->isStaple || $inPantry?->isBasic()) {
                continue;
            }

            $missing = $amount - ($inPantry->amount ?? 0);
            if ($missing <= 1e-9) {
                continue;
            }

            // auf ganze Packungen aufrunden
            $size = $ingredient->packageSize;
            $toBuy = $size === null ? $missing : ceil($missing / $size - 1e-9) * $size;

            $items[] = new ShoppingItem(null, $id, $ingredient->name, $amount, $toBuy, $ingredient->baseUnit()->code);
        }

        usort($items, fn (ShoppingItem $a, ShoppingItem $b) => [$catalog->ingredient($a->ingredientId)->category->value, $a->name]
            <=> [$catalog->ingredient($b->ingredientId)->category->value, $b->name]);

        return $items;
    }
}
