<?php

declare(strict_types=1);

namespace Domain\Planning;

final readonly class PlanSlot
{
    /** @param list<Suggestion> $alternatives */
    public function __construct(
        public Suggestion $chosen,
        /** @var list<Suggestion> */ public array $alternatives,
    ) {}
}
