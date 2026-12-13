<?php

namespace App\Support;

use App\Models\Adjustment;
use App\Models\Issue;
use App\Models\IssueLine;
use App\Models\IssueRequest;
use App\Models\Lot;
use App\Models\Material;
use App\Models\Order;
use App\Models\StockTransfer;
use App\Models\StoreReceipt;
use App\Models\StoreReturn;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Goods inside the store: issue requests and issues, returns from the floor, transfers, adjustments,
 * receipts of finished goods and scrap, and opening stock. Every quantity change goes through Stock::post().
 */
final class Store
{
    /** @param  array<string, mixed>  $attributes */
    public static function createRequest(array $attributes): IssueRequest
    {
        self::assertDestination($attributes['destination_type'], $attributes['order_id'] ?? null);

        $request = new IssueRequest($attributes);
        $request->forceFill(['number' => Documents::number('ISR', 'issue_request_numbers'), 'requested_by' => Station::actorId(), 'status' => 'draft'])->save();

        return $request;
    }

    /** @param  array<string, mixed>  $attributes */
    public static function updateRequest(IssueRequest $request, array $attributes): void
    {
        self::assertDraft($request);
        $request->fill($attributes);
        self::assertDestination((string) $request->getAttribute('destination_type'), $request->getAttribute('order_id'));
        $request->save();
    }

    /** @param  list<array<string, mixed>>  $lines */
    public static function setLines(IssueRequest $request, array $lines): void
    {
        self::assertDraft($request);

        DB::transaction(function () use ($request, $lines): void {
            $request->lines()->get()->each->delete();

            foreach ($lines as $line) {
                $request->lines()->create($line);
            }
        });
    }

    public static function assertDraft(IssueRequest $request): void
    {
        if ($request->getAttribute('status') !== 'draft') {
            throw ValidationException::withMessages(['status' => 'Only a draft can be changed.']);
        }
    }

    public static function moveRequest(IssueRequest $request, string $to): void
    {
        if ($to === 'submitted' && $request->lines()->doesntExist()) {
            throw ValidationException::withMessages(['status' => 'Add at least one line before submitting.']);
        }

        Documents::move($request, 'issue_request', 'issue_requests', $to, ['submitted', 'approved', 'rejected', 'cancelled']);

        if ($to === 'submitted') {
            Documents::askApproval('issue_requests', 'issue_request.submitted', (string) $request->getAttribute('number'), "/issue-requests/{$request->id}");
        }
    }

    /** Why this lot may not be issued there, or null when it may. */
    public static function refusal(Lot $lot, ?Order $order, string $destinationType): ?string
    {
        $outside = $destinationType === 'external';
        $result = (string) $lot->getAttribute('inspection_result');

        if (! $outside && in_array($result, (array) config('inventory.blocked_inspection_results'), true)) {
            return "{$lot->number}: inspection result is \"".config("inventory.inspection_results.{$result}").'".';
        }

        if ($order !== null && in_array($lot->material?->category?->getAttribute('division'), (array) config('inventory.certified_divisions'), true)) {
            $needed = $order->certifications;

            if ($needed->isNotEmpty() && ! $needed->contains('id', $lot->certification_id)) {
                return "{$lot->number}: order {$order->getAttribute('number')} needs {$needed->pluck('name')->join(' or ')}.";
            }
        }

        $owner = $lot->ownership === 'free_issue' ? $lot->deliveryLine?->delivery?->getAttribute('buyer_id') : null;

        // Free-issue goods belong to the buyer: used on that buyer's orders only, or sent outside.
        if ($owner !== null && ($order === null ? ! $outside : (int) $order->getAttribute('buyer_id') !== (int) $owner)) {
            return "{$lot->number}: free-issue goods of another buyer.";
        }

        return null;
    }

    /**
     * Where the requested materials are, oldest lot first, with the reason when a lot may not be used.
     *
     * @return list<array{lot_id: int, lot: string, material_id: int, location_id: int, location: string, quantity: string, shade_lot: string|null, certification: string|null, refusal: string|null}>
     */
    public static function available(IssueRequest $request): array
    {
        $rows = DB::table('stock_entries as e')
            ->join('locations as l', 'l.id', '=', 'e.location_id')
            ->whereIn('e.material_id', $request->lines()->pluck('material_id'))
            ->groupBy('e.lot_id', 'l.id', 'l.code')
            ->havingRaw('sum(e.quantity) > 0')
            ->orderBy('e.lot_id')
            ->orderBy('l.code')
            ->selectRaw('e.lot_id, l.id as location_id, l.code as location, sum(e.quantity)::numeric(20, 4) as quantity')
            ->get();

        $lots = Lot::query()->with(['material.category', 'certification', 'deliveryLine.delivery'])->findMany($rows->pluck('lot_id'))->keyBy('id');
        $order = $request->order?->load('certifications');
        $type = (string) $request->getAttribute('destination_type');

        return array_values($rows->map(function (object $row) use ($lots, $order, $type): array {
            /** @var Lot $lot */
            $lot = $lots->get((int) $row->lot_id);

            return [
                'lot_id' => $lot->id,
                'lot' => (string) $lot->number,
                'material_id' => (int) $lot->material_id,
                'location_id' => (int) $row->location_id,
                'location' => (string) $row->location,
                'quantity' => (string) $row->quantity,
                'shade_lot' => $lot->shade_lot,
                'certification' => $lot->certification?->getAttribute('name'),
                'refusal' => self::refusal($lot, $order, $type),
            ];
        })->all());
    }

    /**
     * Issues an approved request, once. What is not issued now needs a new request.
     *
     * @param  array{issued_date: string, note?: string|null, lines: list<array{lot_id: int, location_id: int, quantity: string}>}  $data
     */
    public static function issue(IssueRequest $request, array $data): Issue
    {
        return DB::transaction(function () use ($request, $data): Issue {
            $request = IssueRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($request->getAttribute('status') !== 'approved') {
                throw ValidationException::withMessages(['status' => 'Goods are issued only against an approved request.']);
            }

            $order = $request->order?->load('certifications');

            if ($order?->getAttribute('status') === 'cancelled') {
                throw ValidationException::withMessages(['status' => 'The order is cancelled.']);
            }

            $type = (string) $request->getAttribute('destination_type');
            // Materials first (a reservation locks the same row), then lots; both in id order so nothing can deadlock.
            Material::query()->whereIn('id', Lot::query()->whereIn('id', array_column($data['lines'], 'lot_id'))->select('material_id'))->orderBy('id')->lockForUpdate()->get('id');
            $lots = Lot::query()->whereIn('id', array_column($data['lines'], 'lot_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $lots->load(['material.category', 'deliveryLine.delivery']);

            $issue = Issue::query()->create([
                'number' => Documents::number('ISS', 'issue_numbers'),
                'issue_request_id' => $request->id,
                'order_id' => $order?->id,
                'destination_type' => $type,
                'destination' => $request->getAttribute('destination'),
                'issued_date' => $data['issued_date'],
                'note' => $data['note'] ?? null,
                'issued_by' => Station::actorId(),
            ]);

            $totals = [];

            foreach ($data['lines'] as $i => $line) {
                /** @var Lot $lot */
                $lot = $lots->get((int) $line['lot_id']);

                if (($reason = self::refusal($lot, $order, $type)) !== null) {
                    throw ValidationException::withMessages(["lines.{$i}.lot_id" => $reason]);
                }

                if (! Stock::holds($lot, (int) $line['location_id'], (string) $line['quantity'])) {
                    throw ValidationException::withMessages(["lines.{$i}.quantity" => "{$lot->number} does not hold that much at this location."]);
                }

                // Stock reserved for other orders is not ours to take; our own reservation is used first.
                Reservations::assertIssuable($lot, $order?->id, (string) $line['quantity'], "lines.{$i}.quantity");

                $issue->lines()->create($line);
                Stock::post('issue', $lot, (int) $line['location_id'], (string) $line['quantity'], $data['issued_date'], $issue, $order?->id);
                $totals[(int) $lot->material_id][] = (string) $line['quantity'];
            }

            $requested = $request->lines()->pluck('quantity', 'material_id');

            foreach ($totals as $materialId => $quantities) {
                $total = self::sum($quantities);

                if (! $requested->has($materialId) || self::exceeds($total, (string) $requested[$materialId])) {
                    throw ValidationException::withMessages(['lines' => 'More is being issued than was requested.']);
                }

                Stock::warnIfLow($materialId, $total);
            }

            $request->forceFill(['status' => 'issued'])->save();

            return $issue;
        });
    }

    /** @param  array{location_id: int, quantity: string, returned_date: string, reason?: string|null}  $data */
    public static function takeBack(IssueLine $line, array $data): StoreReturn
    {
        return DB::transaction(function () use ($line, $data): StoreReturn {
            $lot = Lot::query()->lockForUpdate()->findOrFail($line->lot_id);
            $open = (string) DB::scalar(
                'select (l.quantity - coalesce((select sum(quantity) from store_returns where issue_line_id = l.id), 0))::numeric(20, 4) from issue_lines l where l.id = ?',
                [$line->id],
            );

            if (self::exceeds((string) $data['quantity'], $open)) {
                throw ValidationException::withMessages(['quantity' => "Only {$open} of this line can still come back."]);
            }

            $return = $line->returns()->create([...$data, 'number' => Documents::number('RET', 'store_return_numbers'), 'returned_by' => Station::actorId()]);
            Stock::post('return', $lot, (int) $data['location_id'], (string) $data['quantity'], $data['returned_date'], $return, $line->issue?->getAttribute('order_id'));

            return $return;
        });
    }

    /** @param  array{from_location_id: int, to_location_id: int, quantity: string, transferred_date: string, note?: string|null}  $data */
    public static function transfer(Lot $lot, array $data): StockTransfer
    {
        return DB::transaction(function () use ($lot, $data): StockTransfer {
            $lot = Lot::query()->lockForUpdate()->findOrFail($lot->id);
            $quantity = ltrim((string) $data['quantity'], '+');

            if (! Stock::holds($lot, (int) $data['from_location_id'], $quantity)) {
                throw ValidationException::withMessages(['quantity' => 'The lot does not hold that much at this location.']);
            }

            $transfer = StockTransfer::query()->create([...$data, 'lot_id' => $lot->id, 'number' => Documents::number('TRF', 'transfer_numbers'), 'transferred_by' => Station::actorId()]);
            Stock::post('transfer', $lot, (int) $data['from_location_id'], "-{$quantity}", $data['transferred_date'], $transfer);
            Stock::post('transfer', $lot, (int) $data['to_location_id'], $quantity, $data['transferred_date'], $transfer);

            return $transfer;
        });
    }

    /** @param  array<string, mixed>  $data */
    public static function requestAdjustment(array $data): Adjustment
    {
        $adjustment = new Adjustment([...$data, 'number' => Documents::number('ADJ', 'adjustment_numbers'), 'requested_by' => Station::actorId()]);
        $adjustment->forceFill(['status' => 'submitted'])->save();
        Approvals::requested($adjustment, 'adjustment');

        Documents::askApproval('adjustments', 'adjustment.submitted', (string) $adjustment->getAttribute('number'), '/adjustments');

        return $adjustment;
    }

    /** Stock changes only on approval, and never below zero. */
    public static function decideAdjustment(Adjustment $adjustment, string $to): void
    {
        DB::transaction(function () use ($adjustment, $to): void {
            $locked = Adjustment::query()->lockForUpdate()->findOrFail($adjustment->id);
            Documents::move($locked, 'adjustment', 'adjustments', $to, ['approved', 'rejected']);

            if ($to !== 'approved') {
                return;
            }

            $lot = Lot::query()->lockForUpdate()->findOrFail($locked->getAttribute('lot_id'));
            $type = (string) $locked->getAttribute('type');
            $quantity = (string) $locked->getAttribute('quantity');
            $takesOut = $type === 'damage' || str_starts_with($quantity, '-');
            $size = ltrim($quantity, '-');

            if ($takesOut && ! Stock::holds($lot, (int) $locked->getAttribute('location_id'), $size)) {
                throw ValidationException::withMessages(['status' => 'The lot no longer holds that much at this location. Reject this adjustment and enter it again.']);
            }

            Stock::post($type, $lot, (int) $locked->getAttribute('location_id'), $quantity, $locked->adjusted_date->toDateString(), $locked);

            if ($takesOut) {
                Stock::warnIfLow((int) $lot->material_id, $size);
            }
        });
    }

    /**
     * Finished goods or scrap handed in by a section: a new lot, owned by the factory.
     *
     * @param  array{material_id: int, location_id: int, order_id?: int|null, quantity: string, received_date: string, source: string, note?: string|null}  $data
     */
    public static function receive(array $data): StoreReceipt
    {
        return DB::transaction(function () use ($data): StoreReceipt {
            $material = Material::query()->with('category')->findOrFail($data['material_id']);

            if (! in_array($material->category?->getAttribute('division'), (array) config('inventory.floor_receipt_divisions'), true)) {
                throw ValidationException::withMessages(['material_id' => 'Only finished goods and scrap are received here. Use a check-in for bought materials.']);
            }

            $lot = self::newLot([
                'material_id' => $material->id,
                'order_id' => $data['order_id'] ?? null,
                'received_date' => $data['received_date'],
            ]);
            $receipt = StoreReceipt::query()->create([
                'number' => Documents::number('SR', 'store_receipt_numbers'),
                'lot_id' => $lot->id,
                'location_id' => $data['location_id'],
                'quantity' => $data['quantity'],
                'received_date' => $data['received_date'],
                'source' => $data['source'],
                'note' => $data['note'] ?? null,
                'received_by' => Station::actorId(),
            ]);
            Stock::post('receipt', $lot, (int) $data['location_id'], (string) $data['quantity'], $data['received_date'], $receipt);

            return $receipt;
        });
    }

    /**
     * One lot of the stock held when the system starts.
     *
     * @param  array<string, mixed>  $attributes  lot attributes
     */
    public static function openingStock(array $attributes, int $locationId, string $quantity): Lot
    {
        $lot = self::newLot($attributes);
        Stock::post('opening', $lot, $locationId, $quantity, $lot->received_date->toDateString(), $lot);

        return $lot;
    }

    /** @param  array<string, mixed>  $attributes */
    private static function newLot(array $attributes): Lot
    {
        return Lot::query()->create(['ownership' => 'own', 'unit_price' => 0, ...$attributes, 'number' => Documents::number('LOT', 'lot_numbers')]);
    }

    private static function assertDestination(string $type, mixed $orderId): void
    {
        if ($type === 'section' && empty($orderId)) {
            throw ValidationException::withMessages(['order_id' => 'An issue to a section needs the order it is for.']);
        }
    }

    /** @param  non-empty-list<string>  $quantities */
    private static function sum(array $quantities): string
    {
        return (string) DB::scalar('select ('.implode(' + ', array_fill(0, count($quantities), '?::numeric')).')::numeric(20, 4)', $quantities);
    }

    private static function exceeds(string $quantity, string $limit): bool
    {
        return (bool) DB::scalar('select ?::numeric > ?::numeric', [$quantity, $limit]);
    }
}
