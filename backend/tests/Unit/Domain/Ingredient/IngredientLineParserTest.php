<?php

declare(strict_types=1);

use Domain\Ingredient\IngredientLineParser;

test('zerlegt Zutatenzeilen', function (string $line, ?float $amount, ?string $unit, string $name) {
    $parsed = (new IngredientLineParser)->parse($line);

    expect([$parsed->amount, $parsed->unit, $parsed->name])->toBe([$amount, $unit, $name]);
})->with([
    ['500 g Mehl', 500.0, 'g', 'Mehl'],
    ['250g Quark', 250.0, 'g', 'Quark'],
    ['1,5 Liter Wasser', 1.5, 'l', 'Wasser'],
    ['1/2 TL Salz', 0.5, 'tl', 'Salz'],
    ['1 ½ EL Öl', 1.5, 'el', 'Öl'],
    ['2-3 Möhren', 3.0, 'stk', 'Möhren'],
    ['2 Eier (Größe M)', 2.0, 'stk', 'Eier'],
    ['1 Zwiebel, gewürfelt', 1.0, 'stk', 'Zwiebel'],
    ['1 Dose Tomaten', 1.0, null, 'Tomaten'],
    ['1 grüne Paprika', 1.0, 'stk', 'grüne Paprika'],
    ['Salz', null, null, 'Salz'],
]);
