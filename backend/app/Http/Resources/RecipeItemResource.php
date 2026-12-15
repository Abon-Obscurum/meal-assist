<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Domain\Recipe\RecipeItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read RecipeItem $resource */
class RecipeItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'ingredient_id' => $this->resource->ingredientId,
            'component_id' => $this->resource->componentId,
            'amount' => $this->resource->quantity->amount,
            'unit' => $this->resource->quantity->unit->code,
            'role' => $this->resource->role->value,
            'optional' => $this->resource->optional,
        ];
    }
}
