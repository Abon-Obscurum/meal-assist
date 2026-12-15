<?php

declare(strict_types=1);

namespace Domain\Ingredient;

use Domain\Shared\Unit;
use InvalidArgumentException;

// Zutatenspezifisch: 1 $from = $amount Basiseinheiten der Zutat (1 stk Zwiebel = 110 g).
final readonly class UnitConversion
{
    public function __construct(
        public Unit $from,
        public float $amount,
    ) {
        if ($amount <= 0) {
            throw new InvalidArgumentException("Umrechnung muss > 0 sein ({$from->code})");
        }
    }
}
