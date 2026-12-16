<?php

namespace App\Models;

use App\Contracts\Attachable;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $invoice_date
 * @property Carbon|null $due_date
 * @property string $currency
 */
#[Fillable(['buyer_id', 'order_id', 'number', 'invoice_date', 'due_date', 'amount', 'currency'])]
class BuyerInvoice extends Model implements Attachable
{
    use Auditable;
    use HasAttachments;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'due_date' => 'date', 'amount' => 'integer'];
    }

    /** @return BelongsTo<Buyer, $this> */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
