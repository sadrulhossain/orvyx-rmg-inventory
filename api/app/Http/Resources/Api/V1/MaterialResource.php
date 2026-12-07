<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Material */
class MaterialResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'material_category_id' => $this->material_category_id,
            'unit_id' => $this->unit_id,
            'colour_id' => $this->colour_id,
            'size_id' => $this->size_id,
            'description' => $this->description,
            'reorder_level' => $this->reorder_level,
            'active' => $this->active,
            'category' => $this->category?->name,
            'unit' => $this->unit?->code,
            'colour' => $this->colour?->name,
            'size' => $this->size?->name,
        ];
    }
}
