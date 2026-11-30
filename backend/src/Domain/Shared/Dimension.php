<?php

declare(strict_types=1);

namespace Domain\Shared;

// Was eine Einheit misst. Nur gleiche Dimensionen lassen sich direkt addieren.
enum Dimension: string
{
    case Mass = 'mass';     // Basis: g
    case Volume = 'volume'; // Basis: ml
    case Count = 'count';   // Basis: Stück

    public function baseUnitCode(): string
    {
        return match ($this) {
            self::Mass => 'g',
            self::Volume => 'ml',
            self::Count => 'stk',
        };
    }
}
