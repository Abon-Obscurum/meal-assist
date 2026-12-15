<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Domain\Recipe\Recipe;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read Recipe $resource */
class RecipeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'type' => $this->resource->type->value,
            'servings' => $this->resource->servings,
            'keeps_days' => $this->resource->keepsDays,
            'freezable' => $this->resource->freezable,
            'source_url' => $this->resource->sourceUrl,
            'steps' => $this->resource->steps,
            'rating_avg' => $this->resource->ratingAvg,
            'times_cooked' => $this->resource->timesCooked,
            'last_cooked_at' => $this->resource->lastCookedAt?->format(DATE_ATOM),
            'items' => RecipeItemResource::collection($this->resource->items),
        ];
    }
}
