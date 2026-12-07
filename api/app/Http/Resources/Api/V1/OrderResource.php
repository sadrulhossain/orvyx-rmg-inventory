<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Order;
use App\Models\OrderLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'buyer_id' => $this->buyer_id,
            'buyer' => $this->buyer?->name,
            'style_id' => $this->style_id,
            'style' => $this->style?->code,
            'buyer_reference' => $this->buyer_reference,
            'order_date' => $this->order_date->toDateString(),
            'ship_date' => $this->ship_date?->toDateString(),
            'status' => $this->status,
            'next_statuses' => $this->nextStatuses(),
            'packing_method' => $this->packing_method,
            'pieces_per_carton' => $this->pieces_per_carton,
            'packing_notes' => $this->packing_notes,
            'notes' => $this->notes,
            'total_quantity' => (int) ($this->lines_sum_quantity ?? ($this->relationLoaded('lines') ? $this->lines->sum('quantity') : 0)),
            'certification_ids' => $this->whenLoaded('certifications', fn () => $this->certifications->pluck('id')->all()),
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn (OrderLine $line) => [
                'colour_id' => $line->colour_id,
                'size_id' => $line->size_id,
                'quantity' => $line->quantity,
            ])->all()),
        ];
    }
}
