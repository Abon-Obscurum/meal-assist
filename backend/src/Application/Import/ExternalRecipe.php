<?php

declare(strict_types=1);

namespace Application\Import;

// Rohdaten einer Rezeptseite, noch ohne Zutaten-Zuordnung.
final readonly class ExternalRecipe
{
    /** @param list<string> $ingredientLines */
    public function __construct(
        public string $name,
        public ?int $servings,
        public array $ingredientLines,
        public ?string $steps,
    ) {}
}
