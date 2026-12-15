<?php

declare(strict_types=1);

namespace Domain\Shared;

use InvalidArgumentException;

// Standard-Einheiten nach Code.
final class Units
{
    public static function get(string $code): Unit
    {
        [$dimension, $toBase] = match ($code) {
            'g' => [Dimension::Mass, 1],
            'kg' => [Dimension::Mass, 1000],
            'prise' => [Dimension::Mass, 0.5],
            'ml' => [Dimension::Volume, 1],
            'l' => [Dimension::Volume, 1000],
            'tl' => [Dimension::Volume, 5],
            'el' => [Dimension::Volume, 15],
            'tasse' => [Dimension::Volume, 250],
            'stk' => [Dimension::Count, 1],
            default => throw new InvalidArgumentException("Unbekannte Einheit ({$code})"),
        };

        return new Unit($code, $dimension, $toBase);
    }
}
