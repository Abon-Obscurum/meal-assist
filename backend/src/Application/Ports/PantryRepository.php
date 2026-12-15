<?php

declare(strict_types=1);

namespace Application\Ports;

use Domain\Pantry\PantryItem;

interface PantryRepository
{
    /** @return list<PantryItem> */
    public function all(): array;

    public function put(PantryItem $item): void;

    public function remove(int $ingredientId): void;
}
