<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Domain\Shopping\ShoppingList;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read ShoppingList $resource */
class ShoppingListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'plan_id' => $this->resource->planId,
            'created_at' => $this->resource->createdAt?->format(DATE_ATOM),
            'items' => ShoppingItemResource::collection($this->resource->items),
        ];
    }
}
