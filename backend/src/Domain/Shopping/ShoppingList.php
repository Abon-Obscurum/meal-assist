<?php

declare(strict_types=1);

namespace Domain\Shopping;

use DateTimeImmutable;

final class ShoppingList
{
    /** @param list<ShoppingItem> $items */
    public function __construct(
        public readonly ?int $id,
        public readonly ?int $planId,
        /** @var list<ShoppingItem> */ public readonly array $items,
        public readonly ?DateTimeImmutable $createdAt = null,
    ) {}
}
