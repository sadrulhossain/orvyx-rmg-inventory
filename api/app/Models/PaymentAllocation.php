<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['payment_id', 'invoice_id', 'buyer_invoice_id', 'amount'])]
class PaymentAllocation extends Model
{
    use Auditable;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Allocations are reversed, not changed.'));
        static::deleting(fn () => throw new LogicException('Allocations are reversed, not deleted.'));
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<BuyerInvoice, $this> */
    public function buyerInvoice(): BelongsTo
    {
        return $this->belongsTo(BuyerInvoice::class);
    }
}
