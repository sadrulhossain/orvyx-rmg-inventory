<?php

namespace App\Support;

use App\Models\Lot;
use App\Models\StockCount;
use App\Models\StockCountLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Counting the store. The sheet lists what the ledger held when it was made; people count without seeing it;
 * an approved variance is posted as an adjustment entry with its reason, never as a quantity edit.
 */
final class StockCounts
{
    /** @param  array{division?: string|null, location_id?: int|null, count_date: string, note?: string|null}  $data */
    public static function create(array $data): StockCount
    {
        if (empty($data['division']) && empty($data['location_id'])) {
            throw ValidationException::withMessages(['division' => 'Choose a store division or a location to count.']);
        }

        return DB::transaction(function () use ($data): StockCount {
            // The snapshot is taken first and the balances stop at it, so the sheet is one consistent moment.
            $snapshot = (int) DB::scalar('select coalesce(max(id), 0) from stock_entries');
            $rows = DB::select(<<<'SQL'
                select e.lot_id, e.location_id, e.material_id, sum(e.quantity)::numeric(20, 4) as quantity
                from stock_entries e
                join materials m on m.id = e.material_id
                join material_categories c on c.id = m.material_category_id
                where e.id <= ? and (?::text is null or c.division = ?::text) and (?::bigint is null or e.location_id = ?::bigint)
                group by e.lot_id, e.location_id, e.material_id
                having sum(e.quantity) > 0
                order by e.material_id, e.lot_id, e.location_id
                SQL, [$snapshot, $data['division'] ?? null, $data['division'] ?? null, $data['location_id'] ?? null, $data['location_id'] ?? null]);

            if ($rows === []) {
                throw ValidationException::withMessages(['division' => 'There is no stock there to count.']);
            }

            $count = new StockCount([...$data, 'number' => Documents::number('SC', 'stock_count_numbers'), 'created_by' => Station::actorId()]);
            $count->forceFill(['status' => 'open', 'snapshot_entry_id' => $snapshot])->save();

            foreach ($rows as $row) {
                $count->lines()->create([
                    'lot_id' => $row->lot_id, 'location_id' => $row->location_id, 'material_id' => $row->material_id,
                    'expected_quantity' => $row->quantity,
                ]);
            }

            return $count;
        });
    }

    /** @param  list<array{id: int, counted_quantity: string}>  $entries */
    public static function enter(StockCount $count, array $entries): void
    {
        if ($count->getAttribute('status') !== 'open') {
            throw ValidationException::withMessages(['status' => 'Only an open count can be changed.']);
        }

        DB::transaction(function () use ($count, $entries): void {
            foreach ($entries as $i => $entry) {
                $line = $count->lines()->whereKey($entry['id'])->first();

                if ($line === null) {
                    throw ValidationException::withMessages(["lines.{$i}.id" => 'This line is not on the sheet.']);
                }

                $line->update(['counted_quantity' => $entry['counted_quantity']]);
            }
        });
    }

    public static function move(StockCount $count, string $to): void
    {
        if ($to === 'submitted' && $count->lines()->whereNull('counted_quantity')->exists()) {
            throw ValidationException::withMessages(['status' => 'Enter a count for every line before submitting. Enter 0 where nothing was found.']);
        }

        Documents::move($count, 'stock_count', 'stock_counts', $to, ['submitted', 'approved', 'rejected', 'cancelled']);

        if ($to === 'submitted') {
            Documents::askApproval('stock_counts', 'stock_count.submitted', (string) $count->getAttribute('number'), "/stock-counts/{$count->id}");
        }
    }

    /** Variance of a line: counted minus expected, signed. */
    public static function variance(StockCountLine $line): ?string
    {
        if ($line->counted_quantity === null) {
            return null;
        }

        return (string) DB::scalar('select (?::numeric - ?::numeric)::numeric(20, 4)', [$line->counted_quantity, $line->expected_quantity]);
    }

    /**
     * Approves a submitted count and posts each variance through the ledger.
     *
     * @param  array<int, string>  $reasons  line id => reason; every line with a variance needs one
     */
    public static function approve(StockCount $count, array $reasons): void
    {
        DB::transaction(function () use ($count, $reasons): void {
            $locked = StockCount::query()->lockForUpdate()->findOrFail($count->id);
            $lines = $locked->lines()->get();
            $missing = [];

            foreach ($lines as $line) {
                $variance = self::variance($line);

                if ($variance !== null && (float) $variance !== 0.0 && trim($reasons[$line->id] ?? '') === '') {
                    $missing["reasons.{$line->id}"] = 'Give the reason for this variance.';
                }
            }

            if ($missing !== []) {
                throw ValidationException::withMessages($missing);
            }

            Documents::move($locked, 'stock_count', 'stock_counts', 'approved', ['approved']);

            // In id order, so two approvals touching the same lots cannot deadlock.
            $lots = Lot::query()->whereIn('id', $lines->pluck('lot_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($lines as $line) {
                $variance = (string) self::variance($line);

                if ((float) $variance === 0.0) {
                    continue;
                }

                $lot = $lots->get($line->lot_id);

                if (str_starts_with($variance, '-') && ! Stock::holds($lot, $line->location_id, ltrim($variance, '-'))) {
                    throw ValidationException::withMessages(['status' => "{$lot->number} no longer holds that much at this location. Reject this count and count again."]);
                }

                $line->forceFill(['reason' => trim($reasons[$line->id])])->save();
                Stock::post('adjustment', $lot, $line->location_id, $variance, $locked->count_date->toDateString(), $line);
            }
        });
    }
}
