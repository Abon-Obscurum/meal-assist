<?php

declare(strict_types=1);

namespace Application\UseCases;

use Application\Ports\IngredientRepository;
use Application\Ports\RecipeRepository;
use Domain\Recipe\Catalog;

// Ein Nutzer, wenige Daten: alles auf einmal laden.
final class LoadCatalog
{
    public function __construct(
        private readonly IngredientRepository $ingredients,
        private readonly RecipeRepository $recipes,
    ) {}

    public function __invoke(): Catalog
    {
        return new Catalog($this->ingredients->all(), $this->recipes->all());
    }
}
