<?php

declare(strict_types=1);

namespace Domain\Plan;

use DateTimeImmutable;

final class Plan
{
    /** @param list<PlannedRecipe> $entries */
    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        /** @var list<PlannedRecipe> */ public readonly array $entries,
        public readonly ?DateTimeImmutable $createdAt = null,
    ) {}

    public function sameAs(self $other): bool
    {
        return $this->id !== null && $this->id === $other->id;
    }
}
