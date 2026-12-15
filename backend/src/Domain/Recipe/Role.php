<?php

declare(strict_types=1);

namespace Domain\Recipe;

enum Role: string
{
    case Protein = 'protein';
    case Carb = 'carb';
    case Veg = 'veg';
    case Sauce = 'sauce';
    case Other = 'other';
}
