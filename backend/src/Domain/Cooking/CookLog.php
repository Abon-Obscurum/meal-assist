<?php

declare(strict_types=1);

namespace Domain\Cooking;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class CookLog
{
    public function __construct(
        public ?int $id,
        public int $recipeId,
        public DateTimeImmutable $cookedAt,
        public ?int $rating = null,
        public ?string $note = null,
        public ?int $actualPortions = null,
        public ?int $actualKeepsDays = null,
    ) {
        if ($rating !== null && ($rating < 1 || $rating > 5)) {
            throw new InvalidArgumentException('Bewertung 1 bis 5');
        }
    }
}
