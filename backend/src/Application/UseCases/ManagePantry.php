<?php

declare(strict_types=1);

namespace Application\UseCases;

use Application\Ports\IngredientRepository;
use Application\Ports\PantryRepository;
use DateTimeImmutable;
use Domain\Pantry\PantryItem;
use Domain\Shared\Quantity;
use Domain\Shared\Units;

final class ManagePantry
{
    public function __construct(
        private readonly PantryRepository $pantry,
        private readonly IngredientRepository $ingredients,
    ) {}

    /** @return list<PantryItem> */
    public function all(): array
    {
        return $this->pantry->all();
    }

    // amount null = Basic
    public function put(int $ingredientId, ?float $amount, ?string $unit, ?DateTimeImmutable $openedAt): PantryItem
    {
        $ingredient = $this->ingredients->get($ingredientId);
        if ($amount !== null) {
            $unit = $unit === null ? $ingredient->baseUnit() : Units::get($unit);
            $amount = $ingredient->toBase(new Quantity($amount, $unit))->amount;
        }
        $item = new PantryItem($ingredientId, $amount, $openedAt);
        $this->pantry->put($item);

        return $item;
    }

    public function remove(int $ingredientId): void
    {
        $this->pantry->remove($ingredientId);
    }
}
