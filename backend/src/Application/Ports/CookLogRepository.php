<?php

declare(strict_types=1);

namespace Application\Ports;

use Domain\Cooking\CookLog;

interface CookLogRepository
{
    public function add(CookLog $log): CookLog;

    /** @return list<CookLog> */
    public function forRecipe(int $recipeId): array;
}
