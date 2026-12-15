<?php

declare(strict_types=1);

namespace Domain\Planning;

use Domain\Ingredient\SubstitutionQuality;

// Vorschlag, muss vom Nutzer bestätigt werden.
final readonly class Substitution
{
    public function __construct(
        public int $fromId,
        public int $toId,
        public SubstitutionQuality $quality,
    ) {}
}
