<?php

declare(strict_types=1);

namespace Application\Ports;

use Domain\Ingredient\Ingredient;

interface IngredientRepository
{
    /** @return list<Ingredient> */
    public function all(): array;

    public function get(int $id): Ingredient;

    public function save(Ingredient $ingredient): Ingredient;

    public function delete(int $id): void;
}
