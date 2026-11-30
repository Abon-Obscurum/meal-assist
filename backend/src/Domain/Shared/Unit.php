<?php

declare(strict_types=1);

namespace Domain\Shared;

use InvalidArgumentException;

// Value Object: Einheit mit Faktor zur Basiseinheit.
final readonly class Unit
{
    public function __construct(
        public string $code,
        public Dimension $dimension,
        public float $toBase,
    ) {
        if ($toBase <= 0) {
            throw new InvalidArgumentException("toBase muss > 0 sein ({$code})");
        }
    }

    public static function base(Dimension $dimension): self
    {
        return new self($dimension->baseUnitCode(), $dimension, 1.0);
    }
}
