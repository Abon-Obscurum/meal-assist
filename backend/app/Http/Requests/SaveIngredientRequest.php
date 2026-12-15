<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Controllers\Api\IngredientController;
use Domain\Ingredient\Category;
use Domain\Ingredient\SubstitutionQuality;
use Domain\Shared\Dimension;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveIngredientRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'category' => ['required', Rule::enum(Category::class)],
            'primary_dimension' => ['required', Rule::enum(Dimension::class)],
            'conversions' => 'array',
            'conversions.*.unit' => ['required', 'distinct', IngredientController::UNITS],
            'conversions.*.amount' => 'required|numeric|gt:0',
            'is_staple' => 'boolean',
            'substitution_group_id' => 'nullable|integer',
            'substitution_quality' => [Rule::enum(SubstitutionQuality::class)],
            'package_size' => 'nullable|numeric|gt:0',
            'aliases' => 'array',
            'aliases.*' => 'required|string|max:255|distinct:ignore_case',
        ];
    }
}
