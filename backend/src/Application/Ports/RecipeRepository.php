<?php

declare(strict_types=1);

namespace Application\Ports;

use Domain\Recipe\Recipe;

interface RecipeRepository
{
    /** @return list<Recipe> */
    public function all(): array;

    public function get(int $id): Recipe;

    public function save(Recipe $recipe): Recipe;

    public function delete(int $id): void;

    public function isPlanned(int $id): bool;
}
