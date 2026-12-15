<?php

declare(strict_types=1);

namespace Domain\Recipe;

use Domain\Shared\Quantity;
use Domain\Shared\Units;
use InvalidArgumentException;

// Zutat ODER Baustein. Bei Bausteinen zählt amount die Portionen (unit stk).
final readonly class RecipeItem
{
    private function __construct(
        public ?int $ingredientId,
        public ?int $componentId,
        public Quantity $quantity,
        public Role $role,
        public bool $optional,
    ) {
        if ($quantity->isZero()) {
            throw new InvalidArgumentException('Menge muss > 0 sein');
        }
    }

    public static function ingredient(int $ingredientId, Quantity $quantity, Role $role = Role::Other, bool $optional = false): self
    {
        return new self($ingredientId, null, $quantity, $role, $optional);
    }

    public static function component(int $componentId, float $portions, Role $role = Role::Other, bool $optional = false): self
    {
        return new self(null, $componentId, new Quantity($portions, Units::get('stk')), $role, $optional);
    }

    public function isComponent(): bool
    {
        return $this->componentId !== null;
    }
}
