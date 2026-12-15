<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Domain\Planning\Suggestion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read Suggestion $resource */
class SuggestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'recipe_id' => $this->resource->recipe->id,
            'name' => $this->resource->recipe->name,
            'score' => round($this->resource->score, 3),
            /** @var array<string, float> */
            'breakdown' => array_map(fn ($v) => round($v, 3), $this->resource->breakdown),
            'substitutions' => SubstitutionResource::collection($this->resource->substitutions),
        ];
    }
}
