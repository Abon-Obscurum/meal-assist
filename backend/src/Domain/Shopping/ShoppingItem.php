<?php

declare(strict_types=1);

namespace Domain\Shopping;

use DateTimeImmutable;

// Momentaufnahme: Name und Menge ändern sich nicht mehr mit dem Rezept.
final class ShoppingItem
{
    public function __construct(
        public readonly ?int $id,
        public readonly ?int $ingredientId,
        public readonly string $name,
        public readonly float $needed,
        public readonly float $toBuy,
        public readonly string $unit,
        public readonly bool $checked = false,
        public readonly ?DateTimeImmutable $updatedAt = null,
    ) {}

    public function check(bool $checked, DateTimeImmutable $at): self
    {
        return new self(...[...get_object_vars($this), 'checked' => $checked, 'updatedAt' => $at]);
    }
}
