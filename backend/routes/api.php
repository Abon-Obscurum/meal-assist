<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CookLogController;
use App\Http\Controllers\Api\IngredientController;
use App\Http\Controllers\Api\PantryController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\PlannerController;
use App\Http\Controllers\Api\RecipeController;
use App\Http\Controllers\Api\RecipeImportController;
use App\Http\Controllers\Api\ShoppingListController;
use App\Http\Controllers\Api\SubstitutionGroupController;
use Illuminate\Support\Facades\Route;

// Prefix /api/v1
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);

    Route::apiResource('ingredients', IngredientController::class);
    Route::post('ingredients/{ingredient}/merge', [IngredientController::class, 'merge']);
    Route::apiResource('substitution-groups', SubstitutionGroupController::class)->except('show');
    Route::post('recipes/import', RecipeImportController::class)->middleware('throttle:20,1');
    Route::apiResource('recipes', RecipeController::class);

    Route::get('recipes/{recipe}/cook-logs', [CookLogController::class, 'index']);
    Route::post('recipes/{recipe}/cook-logs', [CookLogController::class, 'store']);

    Route::get('pantry', [PantryController::class, 'index']);
    Route::put('pantry/{ingredient}', [PantryController::class, 'update']);
    Route::delete('pantry/{ingredient}', [PantryController::class, 'destroy']);

    Route::post('planner/week', [PlannerController::class, 'week']);
    Route::post('planner/suggestions', [PlannerController::class, 'suggestions']);

    Route::apiResource('plans', PlanController::class);
    Route::post('plans/{plan}/shopping-list', [ShoppingListController::class, 'store']);

    Route::apiResource('shopping-lists', ShoppingListController::class)->only(['index', 'show', 'destroy']);
    Route::patch('shopping-lists/{shoppingList}/items/{item}', [ShoppingListController::class, 'checkItem']);
});
