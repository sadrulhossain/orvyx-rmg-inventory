<?php

namespace App\Http\Resources\Api\V1;

use App\Models\StoreReceipt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StoreReceipt */
class StoreReceiptResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->getAttribute('number'),
            'lot_id' => $this->getAttribute('lot_id'),
            'lot' => $this->lot?->number,
            'material' => $this->lot?->material?->name,
            'material_code' => $this->lot?->material?->code,
            'unit' => $this->lot?->material?->unit?->getAttribute('code'),
            'order' => $this->lot?->order?->getAttribute('number'),
            'location' => $this->location?->getAttribute('code'),
            'quantity' => $this->getAttribute('quantity'),
            'received_date' => $this->received_date->toDateString(),
            'source' => $this->getAttribute('source'),
            'note' => $this->getAttribute('note'),
            'received_by' => $this->receiver?->name,
        ];
    }
}
