<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Style;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Style */
class StyleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'buyer_id' => $this->buyer_id,
            'buyer' => $this->buyer?->name,
            'description' => $this->description,
            'active' => $this->active,
            'bom_lines_count' => $this->whenCounted('bomLines'),
            'bom_lines' => BomLineResource::collection($this->whenLoaded('bomLines')),
        ];
    }
}
