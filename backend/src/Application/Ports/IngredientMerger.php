<?php

declare(strict_types=1);

namespace Application\Ports;

use Domain\Ingredient\Ingredient;

interface IngredientMerger
{
    // Hängt alle Verweise von $sourceId auf $merged um und löscht die Quelle (atomar).
    public function merge(Ingredient $merged, int $sourceId): Ingredient;
}
