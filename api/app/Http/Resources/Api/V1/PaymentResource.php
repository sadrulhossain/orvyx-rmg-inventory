<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Payment;
use App\Models\PaymentAllocation;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payment */
class PaymentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->getAttribute('number'),
            'direction' => $this->getAttribute('direction'),
            'party_id' => $this->getAttribute('supplier_id') ?? $this->getAttribute('buyer_id'),
            'party' => $this->supplier->name ?? $this->buyer?->getAttribute('name'),
            'method' => $this->method?->getAttribute('name'),
            'payment_date' => $this->payment_date->toDateString(),
            'transaction_number' => $this->getAttribute('transaction_number'),
            'amount' => $this->amount,
            'currency' => $this->currency,
            'exchange_rate' => $this->exchange_rate,
            // What the payment is worth in taka (paisa) at its own rate.
            'bdt_amount' => BigDecimal::of($this->amount)->multipliedBy($this->exchange_rate)->toScale(0, RoundingMode::HalfUp)->toInt(),
            'unallocated' => $this->amount - (int) $this->allocations->sum('amount'),
            'note' => $this->getAttribute('note'),
            'status' => $this->getAttribute('status'),
            'reverses_id' => $this->getAttribute('reverses_id'),
            'reverses' => $this->reverses?->getAttribute('number'),
            'reversed_by_id' => $this->reversal?->id,
            'reversed_by' => $this->reversal?->getAttribute('number'),
            'recorded_by' => $this->recorder?->name,
            'decided_by' => $this->decider?->name,
            'allocations' => $this->allocations->map(fn (PaymentAllocation $a) => [
                'invoice_id' => $a->getAttribute('invoice_id') ?? $a->getAttribute('buyer_invoice_id'),
                'invoice' => $a->invoice->number ?? $a->buyerInvoice?->getAttribute('number'),
                'amount' => (int) $a->getAttribute('amount'),
            ])->all(),
        ];
    }
}
