<?php

declare(strict_types=1);

namespace Domain\Shared;

use InvalidArgumentException;

// Value Object: Menge + Einheit. Unveränderlich, jede Operation liefert ein neues Objekt.
final readonly class Quantity
{
    public function __construct(
        public float $amount,
        public Unit $unit,
    ) {
        if ($amount < 0) {
            throw new InvalidArgumentException('Menge darf nicht negativ sein');
        }
    }

    public function dimension(): Dimension
    {
        return $this->unit->dimension;
    }

    // In Basiseinheit umrechnen (g, ml oder stk)
    public function toBase(): self
    {
        return new self($this->amount * $this->unit->toBase, Unit::base($this->dimension()));
    }

    public function add(self $other): self
    {
        $this->assertSameDimension($other);

        return new self($this->toBase()->amount + $other->toBase()->amount, Unit::base($this->dimension()));
    }

    // Nie unter 0, z. B. Bedarf minus Vorrat
    public function subtractClamped(self $other): self
    {
        $this->assertSameDimension($other);
        $rest = $this->toBase()->amount - $other->toBase()->amount;

        return new self(max(0.0, $rest), Unit::base($this->dimension()));
    }

    public function multiply(float $factor): self
    {
        return new self($this->amount * $factor, $this->unit);
    }

    public function isZero(): bool
    {
        return $this->amount == 0.0;
    }

    public function equals(self $other, float $epsilon = 0.0001): bool
    {
        return $this->dimension() === $other->dimension()
            && abs($this->toBase()->amount - $other->toBase()->amount) < $epsilon;
    }

    private function assertSameDimension(self $other): void
    {
        if ($this->dimension() !== $other->dimension()) {
            throw new IncompatibleUnits($this->unit, $other->unit);
        }
    }
}
