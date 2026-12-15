<?php

declare(strict_types=1);

namespace Application\Ports;

use Application\Import\ExternalRecipe;

interface RecipeSource
{
    public function fetch(string $url): ExternalRecipe;
}
