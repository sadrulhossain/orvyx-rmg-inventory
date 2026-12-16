<?php

namespace App\Models;

use App\Contracts\Attachable;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Never deleted: a mistake is reversed (App\Support\Payments).
 *
 * @property Carbon $payment_date
 * @property int $amount
 * @property string $currency
 * @property numeric-string $exchange_rate
 */
#[Fillable(['number', 'direction', 'supplier_id', 'buyer_id', 'payment_method_id', 'payment_date', 'transaction_number', 'amount', 'currency', 'exchange_rate', 'note', 'reverses_id', 'recorded_by'])]
class Payment extends Model implements Attachable
{
    use Auditable;
    use HasAttachments;

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Payments are reversed, not deleted.'));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['payment_date' => 'date', 'amount' => 'integer', 'exchange_rate' => 'decimal:6'];
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<Buyer, $this> */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    /** @return BelongsTo<PaymentMethod, $this> */
    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /** @return BelongsTo<Payment, $this> */
    public function reverses(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'reverses_id');
    }

    /** @return HasOne<Payment, $this> */
    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_id');
    }

    /** @return HasMany<PaymentAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class)->orderBy('id');
    }
}
