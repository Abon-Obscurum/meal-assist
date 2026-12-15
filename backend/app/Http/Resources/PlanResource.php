<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Domain\Plan\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read Plan $resource */
class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'created_at' => $this->resource->createdAt?->format(DATE_ATOM),
            'entries' => PlannedRecipeResource::collection($this->resource->entries),
        ];
    }
}
