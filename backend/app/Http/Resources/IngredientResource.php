<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Domain\Ingredient\Ingredient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read Ingredient $resource */
class IngredientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'category' => $this->resource->category->value,
            'primary_dimension' => $this->resource->primaryDimension->value,
            'conversions' => UnitConversionResource::collection($this->resource->conversions),
            'is_staple' => $this->resource->isStaple,
            'substitution_group_id' => $this->resource->substitutionGroupId,
            'substitution_quality' => $this->resource->substitutionQuality->value,
            'package_size' => $this->resource->packageSize,
            'aliases' => $this->resource->aliases,
        ];
    }
}
