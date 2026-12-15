<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Domain\Plan\PlannedRecipe;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read PlannedRecipe $resource */
class PlannedRecipeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'recipe_id' => $this->resource->recipeId,
            'portions' => $this->resource->portions,
            'day_from' => $this->resource->dayFrom,
            'day_to' => $this->resource->dayTo,
            /** @var list<array{from_id: int, to_id: int}> */
            'substitutions' => array_map(
                fn ($from, $to) => ['from_id' => $from, 'to_id' => $to],
                array_keys($this->resource->substitutions), array_values($this->resource->substitutions),
            ),
        ];
    }
}
