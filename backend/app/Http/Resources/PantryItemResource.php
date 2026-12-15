<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Domain\Pantry\PantryItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read PantryItem $resource */
class PantryItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'ingredient_id' => $this->resource->ingredientId,
            'amount' => $this->resource->amount,
            'opened_at' => $this->resource->openedAt?->format(DATE_ATOM),
        ];
    }
}
