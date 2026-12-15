<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Application\Ports\IngredientMerger;
use Application\Ports\IngredientRepository;
use Domain\Ingredient\Ingredient;
use Illuminate\Support\Facades\DB;
use Infrastructure\Persistence\Eloquent\PantryItemModel;
use Infrastructure\Persistence\Eloquent\PlanRecipeModel;
use Infrastructure\Persistence\Eloquent\RecipeItemModel;
use Infrastructure\Persistence\Eloquent\ShoppingItemModel;

final class EloquentIngredientMerger implements IngredientMerger
{
    public function __construct(private readonly IngredientRepository $ingredients) {}

    public function merge(Ingredient $merged, int $sourceId): Ingredient
    {
        return DB::transaction(function () use ($merged, $sourceId) {
            $targetId = $merged->id;
            RecipeItemModel::where('ingredient_id', $sourceId)->update(['ingredient_id' => $targetId]);
            // nur der Verweis, Name und Menge der Liste bleiben
            ShoppingItemModel::where('ingredient_id', $sourceId)->toBase()->update(['ingredient_id' => $targetId]);
            $this->movePantry($sourceId, $targetId);
            $this->moveSubstitutions($sourceId, $targetId);
            $this->ingredients->delete($sourceId);

            return $this->ingredients->save($merged);
        });
    }

    private function movePantry(int $sourceId, int $targetId): void
    {
        $source = PantryItemModel::find($sourceId);
        if ($source === null) {
            return;
        }

        $target = PantryItemModel::find($targetId);
        $amount = $source->amount;
        $openedAt = $source->opened_at;
        if ($target !== null) {
            // Basic (null) gewinnt, sonst addieren
            $amount = $amount === null || $target->amount === null ? null : $amount + $target->amount;
            $openedAt = collect([$openedAt, $target->opened_at])->filter()->min();
        }

        PantryItemModel::updateOrCreate(['ingredient_id' => $targetId], ['amount' => $amount, 'opened_at' => $openedAt]);
        PantryItemModel::destroy($sourceId);
    }

    private function moveSubstitutions(int $sourceId, int $targetId): void
    {
        $swap = fn (int $id) => $id === $sourceId ? $targetId : $id;

        foreach (PlanRecipeModel::all() as $entry) {
            $result = [];
            foreach ($entry->substitutions as $from => $to) {
                if ($swap((int) $from) !== $swap((int) $to)) {
                    $result[$swap((int) $from)] = $swap((int) $to);
                }
            }
            if ($result !== $entry->substitutions) {
                $entry->update(['substitutions' => $result]);
            }
        }
    }
}
