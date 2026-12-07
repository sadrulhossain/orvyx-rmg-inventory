<?php

namespace App\Support;

use App\Models\Lot;
use App\Models\StockEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** The only writer of the stock ledger. Balances are always summed from it. */
final class Stock
{
    /**
     * @param  string  $type  a key of inventory.movements
     * @param  string  $quantity  unsigned; the movement type gives the sign
     */
    public static function post(string $type, Lot $lot, int $locationId, string $quantity, string $date, Model $source): StockEntry
    {
        $sign = (int) config("inventory.movements.{$type}.sign");

        return StockEntry::query()->create([
            'type' => $type,
            'lot_id' => $lot->id,
            'location_id' => $locationId,
            'material_id' => $lot->material_id,
            'order_id' => $lot->order_id,
            'ownership' => $lot->ownership,
            'quantity' => $sign < 0 ? "-{$quantity}" : $quantity,
            'entry_date' => $date,
            'source_type' => class_basename($source),
            'source_id' => $source->getKey(),
            'created_by' => Auth::id(),
        ]);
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
