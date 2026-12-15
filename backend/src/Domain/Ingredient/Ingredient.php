<?php

declare(strict_types=1);

namespace Domain\Ingredient;

use Domain\Shared\Dimension;
use Domain\Shared\IncompatibleUnits;
use Domain\Shared\InvalidOperation;
use Domain\Shared\Quantity;
use Domain\Shared\Unit;
use InvalidArgumentException;

final class Ingredient
{
    // Annahme für Stückzutaten ohne Gramm-Umrechnung
    private const DEFAULT_GRAMS_PER_PIECE = 100.0;

    /**
     * @param  list<UnitConversion>  $conversions
     * @param  list<string>  $aliases
     */
    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        public readonly Category $category,
        public readonly Dimension $primaryDimension,
        /** @var list<UnitConversion> */ public readonly array $conversions = [],
        public readonly bool $isStaple = false,
        public readonly ?int $substitutionGroupId = null,
        public readonly SubstitutionQuality $substitutionQuality = SubstitutionQuality::Equal,
        public readonly ?float $packageSize = null, // in Basiseinheit
        /** @var list<string> */ public readonly array $aliases = [],
    ) {
        if (trim($name) === '') {
            throw new InvalidArgumentException('Name darf nicht leer sein');
        }
        if ($packageSize !== null && $packageSize <= 0) {
            throw new InvalidArgumentException('Packungsgröße muss > 0 sein');
        }
    }

    public function sameAs(self $other): bool
    {
        return $this->id !== null && $this->id === $other->id;
    }

    // Duplikat aufnehmen: eigene Werte gewinnen, Lücken werden gefüllt.
    public function absorb(self $other): self
    {
        if ($this->sameAs($other)) {
            throw new InvalidOperation('Zutat kann nicht mit sich selbst zusammengeführt werden');
        }
        if ($this->primaryDimension !== $other->primaryDimension) {
            throw new InvalidOperation('Zusammenführen geht nur bei gleicher Dimension');
        }

        $aliases = [];
        foreach ([...$this->aliases, $other->name, ...$other->aliases] as $alias) {
            $key = IngredientName::normalize($alias);
            if ($key !== IngredientName::normalize($this->name)) {
                $aliases[$key] ??= $alias;
            }
        }

        $conversions = [];
        foreach ([...$this->conversions, ...$other->conversions] as $conversion) {
            $conversions[$conversion->from->code] ??= $conversion;
        }

        return new self(...[
            ...get_object_vars($this),
            'aliases' => array_values($aliases),
            'conversions' => array_values($conversions),
            'isStaple' => $this->isStaple || $other->isStaple,
            'substitutionGroupId' => $this->substitutionGroupId ?? $other->substitutionGroupId,
            'packageSize' => $this->packageSize ?? $other->packageSize,
        ]);
    }

    public function baseUnit(): Unit
    {
        return Unit::base($this->primaryDimension);
    }

    // Rechnet eine Menge in die Basiseinheit dieser Zutat um.
    public function toBase(Quantity $quantity): Quantity
    {
        if ($quantity->unit->dimension === $this->primaryDimension) {
            return $quantity->toBase();
        }

        $conversion = $this->conversionFor($quantity->unit)
            ?? throw new IncompatibleUnits("{$this->name}: keine Umrechnung für {$quantity->unit->code}");

        // Faktor passt die Einheit an, z. B. tl über eine el-Umrechnung
        $factor = $quantity->unit->toBase / $conversion->from->toBase;

        return new Quantity($quantity->amount * $factor * $conversion->amount, $this->baseUnit());
    }

    // Grobes Gewicht, nur zum Vergleichen von Anteilen.
    public function approximateGrams(float $baseAmount): float
    {
        if ($this->primaryDimension !== Dimension::Count) {
            return $baseAmount; // ml ≈ g
        }

        foreach ($this->conversions as $conversion) {
            if ($conversion->from->dimension === Dimension::Mass) {
                // Umrechnung lautet z. B. 1 g = 1/110 stk
                return $baseAmount * $conversion->from->toBase / $conversion->amount;
            }
        }

        return $baseAmount * self::DEFAULT_GRAMS_PER_PIECE;
    }

    private function conversionFor(Unit $unit): ?UnitConversion
    {
        $sameDimension = null;
        foreach ($this->conversions as $conversion) {
            if ($conversion->from->code === $unit->code) {
                return $conversion;
            }
            if ($conversion->from->dimension === $unit->dimension) {
                $sameDimension ??= $conversion;
            }
        }

        return $sameDimension;
    }
}
