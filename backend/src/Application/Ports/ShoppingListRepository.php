<?php

declare(strict_types=1);

namespace Application\Ports;

use Domain\Shopping\ShoppingItem;
use Domain\Shopping\ShoppingList;

interface ShoppingListRepository
{
    /** @return list<ShoppingList> */
    public function all(): array;

    public function get(int $id): ShoppingList;

    public function create(ShoppingList $list): ShoppingList;

    public function updateItem(ShoppingItem $item): void;

    public function delete(int $id): void;
}
