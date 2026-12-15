<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SuggestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'recipe_id' => $this->resource->recipe->id,
            'name' => $this->resource->recipe->name,
            'score' => round($this->resource->score, 3),
            'breakdown' => array_map(fn ($v) => round($v, 3), $this->resource->breakdown),
            'substitutions' => array_map(fn ($s) => [
                'from_id' => $s->fromId,
                'to_id' => $s->toId,
                'quality' => $s->quality->value,
            ], $this->resource->substitutions),
        ];
    }
}
