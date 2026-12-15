<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Application\Ports\RecipeRepository;
use Domain\Recipe\Recipe;
use Domain\Recipe\RecipeItem;
use Domain\Recipe\RecipeType;
use Domain\Recipe\Role;
use Domain\Shared\NotFound;
use Domain\Shared\Quantity;
use Domain\Shared\Units;
use Illuminate\Support\Facades\DB;
use Infrastructure\Persistence\Eloquent\PlanRecipeModel;
use Infrastructure\Persistence\Eloquent\RecipeModel;

final class EloquentRecipeRepository implements RecipeRepository
{
    public function all(): array
    {
        return RecipeModel::with('items')->orderBy('name')->get()->map($this->toDomain(...))->all();
    }

    public function get(int $id): Recipe
    {
        $model = RecipeModel::with('items')->find($id) ?? throw new NotFound("Rezept {$id} nicht gefunden");

        return $this->toDomain($model);
    }

    public function save(Recipe $recipe): Recipe
    {
        return DB::transaction(function () use ($recipe) {
            $model = $recipe->id === null ? new RecipeModel : RecipeModel::findOrFail($recipe->id);
            $model->fill([
                'name' => $recipe->name,
                'type' => $recipe->type->value,
                'servings' => $recipe->servings,
                'keeps_days' => $recipe->keepsDays,
                'freezable' => $recipe->freezable,
                'source_url' => $recipe->sourceUrl,
                'steps' => $recipe->steps,
                'rating_avg' => $recipe->ratingAvg,
                'times_rated' => $recipe->timesRated,
                'times_cooked' => $recipe->timesCooked,
                'last_cooked_at' => $recipe->lastCookedAt,
            ])->save();

            $model->items()->delete();
            foreach ($recipe->items as $item) {
                $model->items()->create([
                    'ingredient_id' => $item->ingredientId,
                    'component_id' => $item->componentId,
                    'amount' => $item->quantity->amount,
                    'unit' => $item->quantity->unit->code,
                    'role' => $item->role->value,
                    'optional' => $item->optional,
                ]);
            }

            return $this->get($model->id);
        });
    }

    public function delete(int $id): void
    {
        RecipeModel::destroy($id);
    }

    public function isPlanned(int $id): bool
    {
        return PlanRecipeModel::where('recipe_id', $id)->exists();
    }

    private function toDomain(RecipeModel $model): Recipe
    {
        $items = $model->items->map(fn ($i) => $i->component_id !== null
            ? RecipeItem::component($i->component_id, $i->amount, Role::from($i->role), $i->optional)
            : RecipeItem::ingredient($i->ingredient_id, new Quantity($i->amount, Units::get($i->unit)), Role::from($i->role), $i->optional)
        )->all();

        return new Recipe(
            $model->id,
            $model->name,
            RecipeType::from($model->type),
            $model->servings,
            $items,
            $model->keeps_days,
            $model->freezable,
            $model->source_url,
            $model->steps,
            $model->rating_avg,
            $model->times_rated,
            $model->times_cooked,
            $model->last_cooked_at,
        );
    }
}
