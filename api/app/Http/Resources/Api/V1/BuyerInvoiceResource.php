<?php

namespace App\Http\Resources\Api\V1;

use App\Models\BuyerInvoice;
use App\Support\Payments;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BuyerInvoice */
class BuyerInvoiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'buyer_id' => $this->getAttribute('buyer_id'),
            'buyer' => $this->buyer?->getAttribute('name'),
            'order_id' => $this->getAttribute('order_id'),
            'order' => $this->order?->getAttribute('number'),
            'number' => $this->getAttribute('number'),
            'invoice_date' => $this->invoice_date->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'amount' => $this->amount,
            'currency' => $this->currency,
            'paid' => (int) $this->getAttribute('paid'),
            'balance' => $this->amount - (int) $this->getAttribute('paid'),
            'status' => Payments::status($this->amount, (int) $this->getAttribute('paid')),
        ];
    }
}
