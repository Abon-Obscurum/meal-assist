<?php

declare(strict_types=1);

namespace Domain\Ingredient;

// unit null = keine bekannte Einheit
final readonly class ParsedLine
{
    public function __construct(
        public ?float $amount,
        public ?string $unit,
        public string $name,
    ) {}
}
