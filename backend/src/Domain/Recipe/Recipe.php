<?php

declare(strict_types=1);

namespace Domain\Recipe;

use DateTimeImmutable;
use InvalidArgumentException;

final class Recipe
{
    /** @param list<RecipeItem> $items */
    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        public readonly RecipeType $type,
        public readonly int $servings,
        /** @var list<RecipeItem> */ public readonly array $items,
        public readonly int $keepsDays = 3,
        public readonly bool $freezable = false,
        public readonly ?string $sourceUrl = null,
        public readonly ?string $steps = null,
        public readonly ?float $ratingAvg = null,
        public readonly int $timesRated = 0,
        public readonly int $timesCooked = 0,
        public readonly ?DateTimeImmutable $lastCookedAt = null,
    ) {
        if (trim($name) === '') {
            throw new InvalidArgumentException('Name darf nicht leer sein');
        }
        if ($servings < 1 || $keepsDays < 1) {
            throw new InvalidArgumentException('Portionen und Haltbarkeit müssen >= 1 sein');
        }
    }

    public function sameAs(self $other): bool
    {
        return $this->id !== null && $this->id === $other->id;
    }

    // Neues Objekt mit aktualisierten Kochwerten.
    public function cooked(DateTimeImmutable $at, ?int $rating): self
    {
        $avg = $this->ratingAvg;
        $rated = $this->timesRated;
        if ($rating !== null) {
            $avg = (($avg ?? 0) * $rated + $rating) / ($rated + 1);
            $rated++;
        }

        return new self(...[
            ...get_object_vars($this),
            'ratingAvg' => $avg,
            'timesRated' => $rated,
            'timesCooked' => $this->timesCooked + 1,
            'lastCookedAt' => $this->lastCookedAt === null ? $at : max($this->lastCookedAt, $at),
        ]);
    }

    // Übernimmt die Kochwerte eines bestehenden Rezepts (beim Bearbeiten).
    public function withStatsOf(self $other): self
    {
        return new self(...[
            ...get_object_vars($this),
            'ratingAvg' => $other->ratingAvg,
            'timesRated' => $other->timesRated,
            'timesCooked' => $other->timesCooked,
            'lastCookedAt' => $other->lastCookedAt,
        ]);
    }
}
