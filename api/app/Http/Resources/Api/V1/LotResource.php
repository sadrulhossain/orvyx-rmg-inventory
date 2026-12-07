<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Inspection;
use App\Models\Lot;
use App\Models\StockEntry;
use App\Models\SupplierReturn;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Lot */
class LotResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'material' => $this->material?->name,
            'material_code' => $this->material?->code,
            'unit' => $this->material?->unit?->code,
            'supplier' => $this->supplier?->name,
            'order' => $this->whenLoaded('order', fn () => $this->order?->number),
            'ownership' => $this->ownership,
            'shade_lot' => $this->shade_lot,
            'certification' => $this->whenLoaded('certification', fn () => $this->certification?->name),
            'certificate_number' => $this->certificate_number,
            'received_date' => $this->received_date->toDateString(),
            'inspection_result' => $this->inspection_result,
            'balance' => (string) ($this->getAttribute('entries_sum_quantity') ?? '0.0000'),
            'balances' => $this->whenLoaded('entries', fn () => Stock::balances($this->resource)),
            'inspections' => $this->whenLoaded('inspections', fn () => $this->inspections->map(fn (Inspection $i) => [
                'inspected_date' => $i->inspected_date->toDateString(),
                'result' => $i->result,
                'inspected_quantity' => $i->inspected_quantity,
                'defect_points' => $i->defect_points,
                'note' => $i->note,
                'inspected_by' => $i->inspector?->name,
            ])->all()),
            'returns' => $this->whenLoaded('returns', fn () => $this->returns->map(fn (SupplierReturn $r) => [
                'number' => $r->number,
                'returned_date' => $r->returned_date->toDateString(),
                'quantity' => $r->quantity,
                'location' => $r->location?->code,
                'reason' => $r->reason,
            ])->all()),
            'entries' => $this->whenLoaded('entries', fn () => $this->entries->map(fn (StockEntry $e) => [
                'entry_date' => $e->entry_date->toDateString(),
                'type' => config("inventory.movements.{$e->type}.label"),
                'location' => $e->location?->code,
                'quantity' => $e->quantity,
            ])->all()),
        ];
    }
}
