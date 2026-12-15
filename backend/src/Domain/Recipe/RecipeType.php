<?php

declare(strict_types=1);

namespace Domain\Recipe;

enum RecipeType: string
{
    case Dish = 'dish';
    case Component = 'component';
}
