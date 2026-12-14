<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Invoice;
use App\Support\Payments;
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
            'due_date' => $this->due_date?->toDateString(),
            'amount' => $this->amount,
            'currency' => $this->currency,
            'tax_amount' => (int) $this->tax_amount,
            'paid' => (int) $this->getAttribute('paid'),
            'balance' => $this->amount - (int) $this->getAttribute('paid'),
            'status' => Payments::status($this->amount, (int) $this->getAttribute('paid')),
            'deliveries' => $this->whenLoaded('deliveries', fn () => $this->deliveries->pluck('number')->implode(', ')),
        ];
    }
}
