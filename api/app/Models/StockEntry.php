<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One line of the stock ledger. Append-only (here and by a database trigger); the entry itself is the record,
 * so it is not copied to the audit log. Write through App\Support\Stock.
 *
 * @property Carbon $entry_date
 */
#[Fillable(['type', 'lot_id', 'location_id', 'material_id', 'order_id', 'ownership', 'quantity', 'entry_date', 'source_type', 'source_id', 'unit_cost', 'created_by'])]
class StockEntry extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The stock ledger is append-only.'));
        static::deleting(fn () => throw new LogicException('The stock ledger is append-only.'));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['entry_date' => 'date', 'quantity' => 'decimal:4'];
    }

    /** @return BelongsTo<Lot, $this> */
    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    /** @return BelongsTo<Material, $this> */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
