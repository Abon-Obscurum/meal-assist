<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Domain\Cooking\CookLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read CookLog $resource */
class CookLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'recipe_id' => $this->resource->recipeId,
            'cooked_at' => $this->resource->cookedAt->format(DATE_ATOM),
            'rating' => $this->resource->rating,
            'note' => $this->resource->note,
            'actual_portions' => $this->resource->actualPortions,
            'actual_keeps_days' => $this->resource->actualKeepsDays,
        ];
    }
}
