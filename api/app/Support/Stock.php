<?php

namespace App\Support;

use App\Models\Lot;
use App\Models\StockEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/** The only writer of the stock ledger. Balances are always summed from it. */
final class Stock
{
    /**
     * @param  string  $type  a key of inventory.movements
     * @param  string  $quantity  unsigned when the movement type gives the sign, signed when it does not (sign 0)
     * @param  int|null  $orderId  the order the movement is for, when it is not the lot's own
     */
    public static function post(string $type, Lot $lot, int $locationId, string $quantity, string $date, Model $source, ?int $orderId = null): StockEntry
    {
        $sign = (int) config("inventory.movements.{$type}.sign");
        $quantity = ltrim($quantity, '+');

        return StockEntry::query()->create([
            'type' => $type,
            'lot_id' => $lot->id,
            'location_id' => $locationId,
            'material_id' => $lot->material_id,
            'order_id' => $orderId ?? $lot->order_id,
            'ownership' => $lot->ownership,
            'quantity' => $sign < 0 ? "-{$quantity}" : $quantity,
            'entry_date' => $date,
            'source_type' => class_basename($source),
            'source_id' => $source->getKey(),
            'unit_cost' => $lot->unit_price,
            'created_by' => Station::actorId(),
        ]);
    }

    /**
     * Tells those who watch stock when taking goods out brought a material below its reorder level.
     * Silent while it was already below, so one shortage is reported once.
     */
    public static function warnIfLow(int $materialId, string $takenOut): void
    {
        $low = DB::selectOne(<<<'SQL'
            select m.code, m.name, m.reorder_level as level, coalesce(sum(e.quantity), 0)::numeric(20, 4) as balance
            from materials m left join stock_entries e on e.material_id = m.id
            where m.id = ? and m.reorder_level is not null
            group by m.id
            having coalesce(sum(e.quantity), 0) < m.reorder_level and coalesce(sum(e.quantity), 0) + ?::numeric >= m.reorder_level
            SQL, [$materialId, $takenOut]);

        // A permission nobody has been given yet has no row; there is nobody to tell.
        if ($low === null || Permission::query()->where('name', 'stock.alerts')->doesntExist()) {
            return;
        }

        Notify::send(User::permission('stock.alerts')->whereNull('suspended_at')->get(), 'stock.low', [
            'material' => "{$low->code} - {$low->name}",
            'quantity' => (string) $low->balance,
            'level' => (string) $low->level,
        ], '/stock');
    }

    /**
     * What a lot holds at each location, empty places left out.
     *
     * @return list<array{location_id: int, location: string, quantity: string}>
     */
    public static function balances(Lot $lot): array
    {
        $rows = DB::table('stock_entries as e')
            ->join('locations as l', 'l.id', '=', 'e.location_id')
            ->where('e.lot_id', $lot->id)
            ->groupBy('l.id', 'l.code')
            ->havingRaw('sum(e.quantity) <> 0')
            ->orderBy('l.code')
            ->selectRaw('l.id as location_id, l.code as location, sum(e.quantity)::numeric(20, 4) as quantity')
            ->get();

        return array_values($rows->map(fn (object $r) => ['location_id' => (int) $r->location_id, 'location' => (string) $r->location, 'quantity' => (string) $r->quantity])->all());
    }

    /** True when the lot holds at least this much at the location. Lock the lot first. */
    public static function holds(Lot $lot, int $locationId, string $quantity): bool
    {
        return (bool) DB::scalar(
            'select coalesce(sum(quantity), 0) >= ?::numeric from stock_entries where lot_id = ? and location_id = ?',
            [$quantity, $lot->id, $locationId],
        );
    }
}
