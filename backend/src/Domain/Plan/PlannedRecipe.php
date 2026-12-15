<?php

declare(strict_types=1);

namespace Domain\Plan;

use InvalidArgumentException;

final readonly class PlannedRecipe
{
    /** @param array<int, int> $substitutions bestätigt: Original-ID => Ersatz-ID */
    public function __construct(
        public int $recipeId,
        public int $portions,
        public ?int $dayFrom = null,
        public ?int $dayTo = null,
        /** @var array<int, int> */ public array $substitutions = [],
    ) {
        if ($portions < 1) {
            throw new InvalidArgumentException('Portionen müssen >= 1 sein');
        }
    }
}
