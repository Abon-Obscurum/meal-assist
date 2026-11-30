<?php

declare(strict_types=1);

namespace Domain\Shared;

use DomainException;

// Eigene Exception: g + Stück geht nicht ohne zutatenspezifische Umrechnung
final class IncompatibleUnits extends DomainException
{
    public function __construct(public readonly Unit $a, public readonly Unit $b)
    {
        parent::__construct("Kann {$a->code} ({$a->dimension->value}) nicht mit {$b->code} ({$b->dimension->value}) verrechnen");
    }
}
