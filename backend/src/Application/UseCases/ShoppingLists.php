<?php

declare(strict_types=1);

namespace Application\UseCases;

use Application\Ports\PantryRepository;
use Application\Ports\PlanRepository;
use Application\Ports\ShoppingListRepository;
use DateTimeImmutable;
use Domain\Shared\NotFound;
use Domain\Shopping\ShoppingItem;
use Domain\Shopping\ShoppingList;
use Domain\Shopping\ShoppingListBuilder;

final class ShoppingLists
{
    public function __construct(
        private readonly ShoppingListRepository $lists,
        private readonly PlanRepository $plans,
        private readonly PantryRepository $pantry,
        private readonly LoadCatalog $loadCatalog,
    ) {}

    /** @return list<ShoppingList> */
    public function all(): array
    {
        return $this->lists->all();
    }

    public function get(int $id): ShoppingList
    {
        return $this->lists->get($id);
    }

    public function generate(int $planId): ShoppingList
    {
        $plan = $this->plans->get($planId);
        $items = (new ShoppingListBuilder)->build(($this->loadCatalog)(), $plan->entries, $this->pantry->all());

        return $this->lists->create(new ShoppingList(null, $planId, $items));
    }

    // Offline-Sync: die neuere Änderung gewinnt.
    public function check(int $listId, int $itemId, bool $checked, DateTimeImmutable $at, DateTimeImmutable $now): ShoppingItem
    {
        foreach ($this->lists->get($listId)->items as $item) {
            if ($item->id !== $itemId) {
                continue;
            }
            $at = min($at, $now);
            if ($item->updatedAt !== null && $item->updatedAt > $at) {
                return $item;
            }
            $updated = $item->check($checked, $at);
            $this->lists->updateItem($updated);

            return $updated;
        }

        throw new NotFound("Eintrag {$itemId} nicht gefunden");
    }

    public function delete(int $id): void
    {
        $this->lists->get($id);
        $this->lists->delete($id);
    }
}
