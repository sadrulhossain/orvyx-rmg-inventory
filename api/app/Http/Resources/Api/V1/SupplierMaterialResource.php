<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SupplierMaterial;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SupplierMaterial */
class SupplierMaterialResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'supplier_id' => $this->supplier_id,
            'material_id' => $this->material_id,
            'quality' => $this->quality,
            'certification_id' => $this->certification_id,
            'supplier' => $this->supplier?->name,
            'material' => $this->material?->name,
            'material_code' => $this->material?->code,
            'certification' => $this->certification?->name,
        ];
    }
}
