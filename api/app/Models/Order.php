<?php

namespace App\Models;

use App\Contracts\Attachable;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $order_date
 * @property Carbon|null $ship_date
 */
#[Fillable(['number', 'buyer_id', 'style_id', 'buyer_reference', 'order_date', 'ship_date', 'packing_method', 'pieces_per_carton', 'packing_notes', 'notes'])]
class Order extends Model implements Attachable
{
    use Auditable;
    use HasAttachments;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['order_date' => 'date', 'ship_date' => 'date', 'pieces_per_carton' => 'integer'];
    }

    /**
     * Statuses this order may move to (config/inventory.php).
     *
     * @return list<string>
     */
    public function nextStatuses(): array
    {
        return (array) config("inventory.flows.order.{$this->status}", []);
    }

    /** A closed or cancelled order no longer changes. */
    public function isLocked(): bool
    {
        return $this->nextStatuses() === [];
    }

    /** @return BelongsTo<Buyer, $this> */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    /** @return BelongsTo<Style, $this> */
    public function style(): BelongsTo
    {
        return $this->belongsTo(Style::class);
    }

    /** @return HasMany<OrderLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class)->orderBy('id');
    }

    /** @return HasOne<OrderPlan, $this> */
    public function plan(): HasOne
    {
        return $this->hasOne(OrderPlan::class);
    }

    /** @return BelongsToMany<Certification, $this> */
    public function certifications(): BelongsToMany
    {
        return $this->belongsToMany(Certification::class);
    }
}
