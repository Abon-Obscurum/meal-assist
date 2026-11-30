<?php

declare(strict_types=1);

namespace Domain\Shared;

// Generische Standard-Einheiten. Später kommen sie aus der DB, das hier ist der Startbestand.
final class Units
{
    /** @return array<string, Unit> */
    public static function defaults(): array
    {
        $list = [
            new Unit('g', Dimension::Mass, 1),
            new Unit('kg', Dimension::Mass, 1000),
            new Unit('prise', Dimension::Mass, 0.5),
            new Unit('ml', Dimension::Volume, 1),
            new Unit('l', Dimension::Volume, 1000),
            new Unit('tl', Dimension::Volume, 5),
            new Unit('el', Dimension::Volume, 15),
            new Unit('tasse', Dimension::Volume, 240),
            new Unit('stk', Dimension::Count, 1),
        ];

        $map = [];
        foreach ($list as $unit) {
            $map[$unit->code] = $unit;
        }

        return $map;
    }

    public static function get(string $code): Unit
    {
        return self::defaults()[strtolower($code)]
            ?? throw new \InvalidArgumentException("Unbekannte Einheit: {$code}");
    }
}
