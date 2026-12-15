<?php

declare(strict_types=1);

namespace Domain\Planning;

use Domain\Recipe\Recipe;

final readonly class Suggestion
{
    /**
     * @param  array<string, float>  $breakdown  Anteile und Strafen
     * @param  list<Substitution>  $substitutions
     */
    public function __construct(
        public Recipe $recipe,
        public float $score,
        /** @var array<string, float> */ public array $breakdown,
        /** @var list<Substitution> */ public array $substitutions = [],
    ) {}

    /** @return array<int, int> */
    public function substitutionMap(): array
    {
        $map = [];
        foreach ($this->substitutions as $s) {
            $map[$s->fromId] = $s->toId;
        }

        return $map;
    }
}
