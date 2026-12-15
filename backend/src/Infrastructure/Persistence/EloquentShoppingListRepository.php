<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Application\Ports\ShoppingListRepository;
use DateTimeImmutable;
use Domain\Shared\NotFound;
use Domain\Shopping\ShoppingItem;
use Domain\Shopping\ShoppingList;
use Illuminate\Support\Facades\DB;
use Infrastructure\Persistence\Eloquent\ShoppingItemModel;
use Infrastructure\Persistence\Eloquent\ShoppingListModel;

final class EloquentShoppingListRepository implements ShoppingListRepository
{
    public function all(): array
    {
        return ShoppingListModel::with('items')->orderByDesc('id')->get()->map($this->toDomain(...))->all();
    }

    public function get(int $id): ShoppingList
    {
        $model = ShoppingListModel::with('items')->find($id) ?? throw new NotFound("Liste {$id} nicht gefunden");

        return $this->toDomain($model);
    }

    public function create(ShoppingList $list): ShoppingList
    {
        return DB::transaction(function () use ($list) {
            $model = ShoppingListModel::create(['plan_id' => $list->planId, 'created_at' => new DateTimeImmutable]);
            foreach ($list->items as $item) {
                $model->items()->create([
                    'ingredient_id' => $item->ingredientId,
                    'name' => $item->name,
                    'needed' => $item->needed,
                    'to_buy' => $item->toBuy,
                    'unit' => $item->unit,
                ]);
            }

            return $this->get($model->id);
        });
    }

    public function updateItem(ShoppingItem $item): void
    {
        ShoppingItemModel::findOrFail($item->id)
            ->fill(['checked' => $item->checked, 'updated_at' => $item->updatedAt])
            ->save();
    }

    public function delete(int $id): void
    {
        ShoppingListModel::destroy($id);
    }

    private function toDomain(ShoppingListModel $model): ShoppingList
    {
        $items = $model->items->map(fn ($i) => new ShoppingItem(
            $i->id, $i->ingredient_id, $i->name, $i->needed, $i->to_buy, $i->unit, $i->checked, $i->updated_at,
        ))->all();

        return new ShoppingList($model->id, $model->plan_id, $items, $model->created_at);
    }
}
