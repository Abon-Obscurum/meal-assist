<?php

declare(strict_types=1);

namespace Domain\Ingredient;

final class IngredientMatcher
{
    /** @var array<string, Ingredient> */
    private array $index = [];

    /** @param list<Ingredient> $ingredients */
    public function __construct(array $ingredients)
    {
        foreach ($ingredients as $ingredient) {
            $this->index[IngredientName::normalize($ingredient->name)] = $ingredient;
        }
        // Aliase danach, damit Namen Vorrang haben
        foreach ($ingredients as $ingredient) {
            foreach ($ingredient->aliases as $alias) {
                $this->index[IngredientName::normalize($alias)] ??= $ingredient;
            }
        }
    }

    public function match(string $text): ?Ingredient
    {
        return $this->index[IngredientName::normalize($text)] ?? null;
    }
}
