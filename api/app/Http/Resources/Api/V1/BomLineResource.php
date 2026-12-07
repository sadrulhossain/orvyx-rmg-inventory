<?php

namespace App\Http\Resources\Api\V1;

use App\Models\PlanMaterial;
use App\Models\StyleBomLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Also wraps PlanMaterial, which has the same fields.
 *
 * @mixin StyleBomLine
 */
class BomLineResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'material_id' => $this->material_id,
            'material_code' => $this->material?->code,
            'material' => $this->material?->name,
            'unit' => $this->material?->unit?->code,
            'colour_id' => $this->colour_id,
            'colour' => $this->colour?->name,
            'size_id' => $this->size_id,
            'size' => $this->size?->name,
            'consumption' => $this->consumption,
            'wastage_percent' => $this->wastage_percent,
        ];
    }
}
