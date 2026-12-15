<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Domain\Planning\Substitution;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read Substitution $resource */
class SubstitutionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'from_id' => $this->resource->fromId,
            'to_id' => $this->resource->toId,
            'quality' => $this->resource->quality->value,
        ];
    }
}
