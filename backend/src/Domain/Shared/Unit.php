<?php

declare(strict_types=1);

namespace Domain\Shared;

use InvalidArgumentException;

// Value Object: eine Einheit mit Umrechnungsfaktor zur Basiseinheit ihrer Dimension.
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

    public function isBase(): bool
    {
        return $this->toBase === 1.0 && $this->code === $this->dimension->baseUnitCode();
    }

    public function equals(self $other): bool
    {
        return $this->code === $other->code;
    }
}
