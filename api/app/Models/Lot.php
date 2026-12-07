<?php

namespace App\Models;

use App\Contracts\Attachable;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $received_date
 */
#[Fillable(['number', 'material_id', 'delivery_line_id', 'supplier_id', 'order_id', 'ownership', 'shade_lot', 'certification_id', 'certificate_number', 'unit_price', 'received_date'])]
class Lot extends Model implements Attachable
{
    use Auditable;
    use HasAttachments;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['received_date' => 'date', 'unit_price' => 'integer'];
    }

    /** @return BelongsTo<Material, $this> */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /** @return BelongsTo<DeliveryLine, $this> */
    public function deliveryLine(): BelongsTo
    {
        return $this->belongsTo(DeliveryLine::class);
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Certification, $this> */
    public function certification(): BelongsTo
    {
        return $this->belongsTo(Certification::class);
    }

    /** @return HasMany<Inspection, $this> */
    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class)->orderBy('id');
    }

    /** @return HasMany<SupplierReturn, $this> */
    public function returns(): HasMany
    {
        return $this->hasMany(SupplierReturn::class)->orderBy('id');
    }

    /** @return HasMany<StockEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(StockEntry::class)->orderBy('id');
    }
}
