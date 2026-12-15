<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Application\Ports\IngredientRepository;
use Domain\Ingredient\Category;
use Domain\Ingredient\Ingredient;
use Domain\Ingredient\SubstitutionQuality;
use Domain\Ingredient\UnitConversion;
use Domain\Shared\Dimension;
use Domain\Shared\NotFound;
use Domain\Shared\Units;
use Illuminate\Support\Facades\DB;
use Infrastructure\Persistence\Eloquent\IngredientModel;

final class EloquentIngredientRepository implements IngredientRepository
{
    public function all(): array
    {
        return IngredientModel::with('units', 'aliases')->orderBy('name')->get()->map($this->toDomain(...))->all();
    }

    public function get(int $id): Ingredient
    {
        $model = IngredientModel::with('units', 'aliases')->find($id) ?? throw new NotFound("Zutat {$id} nicht gefunden");

        return $this->toDomain($model);
    }

    public function save(Ingredient $ingredient): Ingredient
    {
        return DB::transaction(function () use ($ingredient) {
            $model = $ingredient->id === null ? new IngredientModel : IngredientModel::findOrFail($ingredient->id);
            $model->fill([
                'name' => $ingredient->name,
                'category' => $ingredient->category->value,
                'primary_dimension' => $ingredient->primaryDimension->value,
                'is_staple' => $ingredient->isStaple,
                'substitution_group_id' => $ingredient->substitutionGroupId,
                'substitution_quality' => $ingredient->substitutionQuality->value,
                'package_size' => $ingredient->packageSize,
            ])->save();

            $model->units()->delete();
            foreach ($ingredient->conversions as $conversion) {
                $model->units()->create(['unit' => $conversion->from->code, 'amount' => $conversion->amount]);
            }

            $model->aliases()->delete();
            foreach ($ingredient->aliases as $alias) {
                $model->aliases()->create(['alias' => $alias]);
            }

            return $this->get($model->id);
        });
    }

    public function delete(int $id): void
    {
        IngredientModel::destroy($id);
    }

    private function toDomain(IngredientModel $model): Ingredient
    {
        return new Ingredient(
            $model->id,
            $model->name,
            Category::from($model->category),
            Dimension::from($model->primary_dimension),
            $model->units->map(fn ($u) => new UnitConversion(Units::get($u->unit), (float) $u->amount))->all(),
            $model->is_staple,
            $model->substitution_group_id,
            SubstitutionQuality::from($model->substitution_quality),
            $model->package_size,
            $model->aliases->pluck('alias')->all(),
        );
    }
}
