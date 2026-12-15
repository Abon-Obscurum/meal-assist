<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Domain\Planning\PlanSlot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read PlanSlot $resource */
class PlanSlotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'chosen' => new SuggestionResource($this->resource->chosen),
            'alternatives' => SuggestionResource::collection($this->resource->alternatives),
        ];
    }
}
