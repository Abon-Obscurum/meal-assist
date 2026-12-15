<?php

declare(strict_types=1);

namespace Domain\Planning;

use InvalidArgumentException;

final readonly class Weights
{
    public function __construct(
        public float $protein = 1.0,
        public float $shopping = 1.0,
        public float $prep = 1.0,
        public float $leftovers = 1.0,
        public float $rating = 0.5,
    ) {
        if (min($protein, $shopping, $prep, $leftovers, $rating) < 0) {
            throw new InvalidArgumentException('Gewichte dürfen nicht negativ sein');
        }
    }
}
