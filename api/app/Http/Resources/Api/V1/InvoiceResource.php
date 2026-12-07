<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Invoice */
class InvoiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'supplier_id' => $this->supplier_id,
            'supplier' => $this->supplier?->name,
            'number' => $this->number,
            'invoice_date' => $this->invoice_date->toDateString(),
            'amount' => $this->amount,
            'deliveries' => $this->whenLoaded('deliveries', fn () => $this->deliveries->pluck('number')->implode(', ')),
        ];
    }
}
