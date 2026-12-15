<?php

declare(strict_types=1);

namespace Domain\Shared;

use InvalidArgumentException;

// Value Object: Menge + Einheit.
final readonly class Quantity
{
    // Toleranz für Float-Vergleiche
    private const EPSILON = 1e-9;

    public function __construct(
        public float $amount,
        public Unit $unit,
    ) {
        if ($amount < 0) {
            throw new InvalidArgumentException("Menge darf nicht negativ sein ({$amount})");
        }
    }

    public function toBase(): self
    {
        return new self($this->amount * $this->unit->toBase, Unit::base($this->unit->dimension));
    }

    // Ergebnis in der Basiseinheit
    public function add(self $other): self
    {
        $this->assertCompatible($other);
        $base = $this->toBase();

        return new self($base->amount + $other->toBase()->amount, $base->unit);
    }

    // Ergebnis in der Basiseinheit, nie unter 0
    public function subtractClamped(self $other): self
    {
        $this->assertCompatible($other);
        $base = $this->toBase();

        return new self(max(0.0, $base->amount - $other->toBase()->amount), $base->unit);
    }

    public function multiply(float $factor): self
    {
        return new self($this->amount * $factor, $this->unit);
    }

    public function isZero(): bool
    {
        return $this->amount < self::EPSILON;
    }

    public function equals(self $other): bool
    {
        return $this->unit->dimension === $other->unit->dimension
            && abs($this->toBase()->amount - $other->toBase()->amount) < self::EPSILON;
    }

    private function assertCompatible(self $other): void
    {
        if ($this->unit->dimension !== $other->unit->dimension) {
            throw new IncompatibleUnits("{$this->unit->code} und {$other->unit->code} sind nicht kompatibel");
        }
    }
}
