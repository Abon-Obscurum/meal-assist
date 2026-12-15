<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Application\Ports\PantryRepository;
use Domain\Pantry\PantryItem;
use Infrastructure\Persistence\Eloquent\PantryItemModel;

final class EloquentPantryRepository implements PantryRepository
{
    public function all(): array
    {
        return PantryItemModel::orderBy('ingredient_id')->get()
            ->map(fn ($m) => new PantryItem($m->ingredient_id, $m->amount, $m->opened_at))->all();
    }

    public function put(PantryItem $item): void
    {
        PantryItemModel::updateOrCreate(
            ['ingredient_id' => $item->ingredientId],
            ['amount' => $item->amount, 'opened_at' => $item->openedAt],
        );
    }

    public function remove(int $ingredientId): void
    {
        PantryItemModel::destroy($ingredientId);
    }
}
