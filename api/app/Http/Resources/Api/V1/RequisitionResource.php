<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Requisition;
use App\Models\RequisitionLine;
use App\Support\Documents;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Requisition */
class RequisitionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->getAttribute('number'),
            'order_id' => $this->order_id,
            'order' => $this->order?->number,
            'needed_by' => $this->needed_by?->toDateString(),
            'note' => $this->note,
            'status' => $this->getAttribute('status'),
            'next_statuses' => Documents::next('requisition', (string) $this->getAttribute('status')),
            'requested_by' => $this->requester?->name,
            'decided_by' => $this->whenLoaded('decider', fn () => $this->decider?->name),
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn (RequisitionLine $line) => [
                'material_id' => $line->material_id,
                'material' => $line->material?->name,
                'material_code' => $line->material?->code,
                'unit' => $line->material?->unit?->code,
                'quantity' => $line->quantity,
            ])->all()),
        ];
    }
}
