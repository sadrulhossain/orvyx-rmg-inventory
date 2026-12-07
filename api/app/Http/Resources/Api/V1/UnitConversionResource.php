<?php

namespace App\Http\Resources\Api\V1;

use App\Models\UnitConversion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin UnitConversion */
class UnitConversionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'from_unit_id' => $this->from_unit_id,
            'to_unit_id' => $this->to_unit_id,
            'factor' => $this->factor,
            'from' => $this->fromUnit?->code,
            'to' => $this->toUnit?->code,
        ];
    }
}
