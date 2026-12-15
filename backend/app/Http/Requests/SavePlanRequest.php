<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavePlanRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'portions_per_day' => 'integer|min:1',
            'entries' => 'required|array|min:1',
            'entries.*.recipe_id' => 'required|integer',
            'entries.*.portions' => 'required|integer|min:1|max:100',
            'entries.*.substitutions' => 'array',
            'entries.*.substitutions.*.from_id' => 'required|integer',
            'entries.*.substitutions.*.to_id' => 'required|integer',
        ];
    }
}
