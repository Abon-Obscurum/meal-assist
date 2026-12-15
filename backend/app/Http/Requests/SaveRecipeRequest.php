<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Controllers\Api\IngredientController;
use Domain\Recipe\RecipeType;
use Domain\Recipe\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveRecipeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'type' => ['required', Rule::enum(RecipeType::class)],
            'servings' => 'required|integer|min:1|max:100',
            'keeps_days' => 'required|integer|min:1|max:365',
            'freezable' => 'boolean',
            'source_url' => 'nullable|url:http,https|max:2048',
            'steps' => 'nullable|string|max:20000',
            'items' => 'required|array|min:1',
            'items.*.ingredient_id' => 'required_without:items.*.component_id|prohibits:items.*.component_id|integer',
            'items.*.component_id' => 'integer',
            'items.*.amount' => 'required|numeric|gt:0',
            'items.*.unit' => ['required_with:items.*.ingredient_id', IngredientController::UNITS],
            'items.*.role' => [Rule::enum(Role::class)],
            'items.*.optional' => 'boolean',
        ];
    }
}
