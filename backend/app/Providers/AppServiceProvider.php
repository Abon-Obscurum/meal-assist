<?php

namespace App\Providers;

use Application\Ports;
use Illuminate\Support\ServiceProvider;
use Infrastructure\Import;
use Infrastructure\Persistence;

class AppServiceProvider extends ServiceProvider
{
    // Port => Adapter
    public array $bindings = [
        Ports\IngredientMerger::class => Persistence\EloquentIngredientMerger::class,
        Ports\RecipeSource::class => Import\JsonLdRecipeSource::class,
        Ports\IngredientRepository::class => Persistence\EloquentIngredientRepository::class,
        Ports\SubstitutionGroupRepository::class => Persistence\EloquentSubstitutionGroupRepository::class,
        Ports\RecipeRepository::class => Persistence\EloquentRecipeRepository::class,
        Ports\PantryRepository::class => Persistence\EloquentPantryRepository::class,
        Ports\PlanRepository::class => Persistence\EloquentPlanRepository::class,
        Ports\ShoppingListRepository::class => Persistence\EloquentShoppingListRepository::class,
        Ports\CookLogRepository::class => Persistence\EloquentCookLogRepository::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        //
    }
}
