<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Delivery;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Support\Documents;
use App\Support\Purchasing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PurchaseOrder */
class PurchaseOrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->getAttribute('number'),
            'supplier_id' => $this->supplier_id,
            'supplier' => $this->supplier?->name,
            'requisition_id' => $this->requisition_id,
            'requisition' => $this->whenLoaded('requisition', fn () => $this->requisition?->getAttribute('number')),
            'order_id' => $this->order_id,
            'order' => $this->order?->number,
            'order_date' => $this->order_date->toDateString(),
            'expected_date' => $this->expected_date?->toDateString(),
            'ownership' => $this->ownership,
            'currency' => $this->currency,
            'exchange_rate' => $this->exchange_rate,
            'payment_terms_days' => $this->payment_terms_days,
            'note' => $this->note,
            'status' => $this->getAttribute('status'),
            'next_statuses' => Documents::next('purchase_order', (string) $this->getAttribute('status')),
            'decided_by' => $this->whenLoaded('decider', fn () => $this->decider?->name),
            'lines' => $this->whenLoaded('lines', function () {
                $progress = Purchasing::progress($this->resource);

                return $this->lines->map(fn (PurchaseOrderLine $line) => [
                    'id' => $line->id,
                    'material_id' => $line->material_id,
                    'material' => $line->material?->name,
                    'material_code' => $line->material?->code,
                    'unit' => $line->material?->unit?->code,
                    'certification_id' => $line->certification_id,
                    'certification' => $line->certification?->name,
                    'quantity' => $line->quantity,
                    'unit_price' => $line->unit_price,
                    ...($progress[$line->id] ?? []),
                ])->all();
            }),
            'total_amount' => $this->whenLoaded('lines', fn () => array_sum(array_column(Purchasing::progress($this->resource), 'amount'))),
            'deliveries' => $this->whenLoaded('deliveries', fn () => $this->deliveries->map(fn (Delivery $d) => [
                'id' => $d->id,
                'number' => $d->getAttribute('number'),
                'received_date' => $d->received_date->toDateString(),
                'status' => $d->getAttribute('status'),
            ])->all()),
        ];
    }
}
