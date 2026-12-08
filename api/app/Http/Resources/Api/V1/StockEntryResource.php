<?php

namespace App\Http\Resources\Api\V1;

use App\Models\StockEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StockEntry */
class StockEntryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entry_date' => $this->entry_date->toDateString(),
            'type' => $this->getAttribute('type'),
            'lot_id' => $this->getAttribute('lot_id'),
            'lot' => $this->lot?->number,
            'location' => $this->location?->getAttribute('code'),
            'material' => $this->material?->name,
            'material_code' => $this->material?->code,
            'unit' => $this->material?->unit?->getAttribute('code'),
            'order' => $this->order?->getAttribute('number'),
            'ownership' => $this->getAttribute('ownership'),
            'quantity' => $this->quantity,
        ];
    }
}
