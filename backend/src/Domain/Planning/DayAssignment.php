<?php

declare(strict_types=1);

namespace Domain\Planning;

use Domain\Plan\PlannedRecipe;

final readonly class DayAssignment
{
    public function __construct(
        public PlannedRecipe $entry,
        public ?string $hint = null, // 'freeze' oder 'expires'
    ) {}
}
