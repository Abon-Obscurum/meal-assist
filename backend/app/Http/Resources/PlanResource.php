<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'created_at' => $this->resource->createdAt?->format(DATE_ATOM),
            'entries' => array_map(fn ($e) => [
                'recipe_id' => $e->recipeId,
                'portions' => $e->portions,
                'day_from' => $e->dayFrom,
                'day_to' => $e->dayTo,
                'substitutions' => array_map(
                    fn ($from, $to) => ['from_id' => $from, 'to_id' => $to],
                    array_keys($e->substitutions), array_values($e->substitutions),
                ),
            ], $this->resource->entries),
        ];
    }
}
