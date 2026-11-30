<?php
use Domain\Shared\Dimension;
test('Masse hat Basiseinehit g', function(){
    expect(Dimension::Mass->baseUnitCode())->toBe('g');
});

test('Volumen hat Basiseinheit ml', function () {
    expect(Dimension::Volume->baseUnitCode())->toBe('ml');
});

test('Stück hat Basiseinheit pcs', function () {
    expect(Dimension::Count->baseUnitCode())->toBe('stk');
});
