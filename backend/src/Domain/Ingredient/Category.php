<?php

declare(strict_types=1);

namespace Domain\Ingredient;

enum Category: string
{
    case Vegetable = 'vegetable';
    case Fruit = 'fruit';
    case Meat = 'meat';
    case Fish = 'fish';
    case Dairy = 'dairy';
    case Egg = 'egg';
    case Legume = 'legume';
    case Grain = 'grain';
    case Spice = 'spice';
    case Oil = 'oil';
    case Other = 'other';
}
