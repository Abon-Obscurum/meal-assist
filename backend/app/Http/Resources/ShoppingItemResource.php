<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Domain\Shopping\ShoppingItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read ShoppingItem $resource */
class ShoppingItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'ingredient_id' => $this->resource->ingredientId,
            'name' => $this->resource->name,
            'needed' => $this->resource->needed,
            'to_buy' => $this->resource->toBuy,
            'unit' => $this->resource->unit,
            'checked' => $this->resource->checked,
            'updated_at' => $this->resource->updatedAt?->format(DATE_ATOM),
        ];
    }
}
