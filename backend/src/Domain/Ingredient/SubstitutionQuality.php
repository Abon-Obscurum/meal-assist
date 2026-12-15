<?php

declare(strict_types=1);

namespace Domain\Ingredient;

enum SubstitutionQuality: string
{
    case Equal = 'equal';           // gleichwertig
    case Acceptable = 'acceptable'; // geht auch
}
