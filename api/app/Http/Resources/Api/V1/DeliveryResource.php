<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Delivery;
use App\Models\DeliveryLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Delivery */
class DeliveryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->getAttribute('number'),
            'purchase_order_id' => $this->purchase_order_id,
            'purchase_order' => $this->purchaseOrder?->getAttribute('number'),
            'supplier' => $this->supplier?->name,
            'buyer' => $this->buyer?->name,
            'invoice' => $this->whenLoaded('invoice', fn () => $this->invoice?->number),
            'challan_number' => $this->challan_number,
            'received_date' => $this->received_date->toDateString(),
            'note' => $this->note,
            'status' => $this->getAttribute('status'),
            'received_by' => $this->whenLoaded('receiver', fn () => $this->receiver?->name),
            'decided_by' => $this->whenLoaded('decider', fn () => $this->decider?->name),
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn (DeliveryLine $line) => [
                'id' => $line->id,
                'material' => $line->material?->name,
                'material_code' => $line->material?->code,
                'unit' => $line->material?->unit?->code,
                'location' => $line->location?->code,
                'quantity' => $line->quantity,
                'damaged_quantity' => $line->damaged_quantity,
                'shade_lot' => $line->shade_lot,
                'certification' => $line->certification?->name,
                'certificate_number' => $line->certificate_number,
                'lot_id' => $line->lot?->id,
                'lot' => $line->lot?->number,
            ])->all()),
        ];
    }
}
