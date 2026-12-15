<?php

declare(strict_types=1);

namespace Domain\Ingredient;

// Vergleichsform: getrimmt, einfache Leerzeichen, klein.
final class IngredientName
{
    public static function normalize(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $name)));
    }
}
