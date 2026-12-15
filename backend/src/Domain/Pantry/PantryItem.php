<?php

declare(strict_types=1);

namespace Domain\Pantry;

use DateTimeImmutable;
use InvalidArgumentException;

// amount null = Basic (immer da), sonst offener Rest in Basiseinheit.
final readonly class PantryItem
{
    public function __construct(
        public int $ingredientId,
        public ?float $amount = null,
        public ?DateTimeImmutable $openedAt = null,
    ) {
        if ($amount !== null && $amount <= 0) {
            throw new InvalidArgumentException('Restmenge muss > 0 sein');
        }
    }

    public function isBasic(): bool
    {
        return $this->amount === null;
    }
}
