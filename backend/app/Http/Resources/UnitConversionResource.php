<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Domain\Ingredient\UnitConversion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read UnitConversion $resource */
class UnitConversionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'unit' => $this->resource->from->code,
            'amount' => $this->resource->amount,
        ];
    }
}
