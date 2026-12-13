<?php

namespace App\Support;

use App\Models\Lot;
use App\Models\Material;
use App\Models\Order;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stock held back for an order. Reserved stock is not available to other orders; an issue to the order uses its
 * reservation first (it is only others' reservations that block); what is still held is the active reservation
 * minus what the order has already had issued, so nothing is stored but the reservation itself.
 */
final class Reservations
{
    /** Held for one order and material now. */
    public static function held(int $orderId, int $materialId): string
    {
        return (string) DB::scalar(<<<'SQL'
            select greatest(
                coalesce((select sum(quantity) from reservations where order_id = ? and material_id = ? and status = 'active'), 0)
                - coalesce((select -sum(quantity) from stock_entries where order_id = ? and material_id = ? and type in ('issue', 'return')), 0),
                0
            )::numeric(20, 4)
            SQL, [$orderId, $materialId, $orderId, $materialId]);
    }

    /** Held for every order except one, for a material. Pass null to count all orders. */
    public static function heldForOthers(int $materialId, ?int $exceptOrderId): string
    {
        return (string) DB::scalar(<<<'SQL'
            select coalesce(sum(held), 0)::numeric(20, 4) from (
                select greatest(
                    sum(r.quantity) - coalesce((select -sum(e.quantity) from stock_entries e where e.order_id = r.order_id and e.material_id = r.material_id and e.type in ('issue', 'return')), 0),
                    0
                ) as held
                from reservations r
                where r.material_id = ? and r.status = 'active' and (?::bigint is null or r.order_id <> ?::bigint)
                group by r.order_id, r.material_id
            ) t
            SQL, [$materialId, $exceptOrderId, $exceptOrderId]);
    }

    /** Held on one lot for every order except one: reservations that name the lot. */
    public static function heldOnLotForOthers(int $lotId, ?int $exceptOrderId): string
    {
        return (string) DB::scalar(<<<'SQL'
            select coalesce(sum(held), 0)::numeric(20, 4) from (
                select greatest(
                    sum(r.quantity) - coalesce((select -sum(e.quantity) from stock_entries e where e.order_id = r.order_id and e.lot_id = r.lot_id and e.type in ('issue', 'return')), 0),
                    0
                ) as held
                from reservations r
                where r.lot_id = ? and r.status = 'active' and (?::bigint is null or r.order_id <> ?::bigint)
                group by r.order_id, r.lot_id
            ) t
            SQL, [$lotId, $exceptOrderId, $exceptOrderId]);
    }

    public static function onHand(int $materialId): string
    {
        return (string) DB::scalar('select coalesce(sum(quantity), 0)::numeric(20, 4) from stock_entries where material_id = ?', [$materialId]);
    }

    public static function lotOnHand(int $lotId): string
    {
        return (string) DB::scalar('select coalesce(sum(quantity), 0)::numeric(20, 4) from stock_entries where lot_id = ?', [$lotId]);
    }

    /** Free for a new reservation: on hand minus everything held. Lock the material first. */
    public static function available(int $materialId): string
    {
        return (string) DB::scalar('select (?::numeric - ?::numeric)::numeric(20, 4)', [self::onHand($materialId), self::heldForOthers($materialId, null)]);
    }

    /**
     * Reserves for an order out of what its plan needs.
     *
     * @param  array{material_id: int, lot_id?: int|null, quantity: string, note?: string|null}  $data
     */
    public static function reserve(Order $order, array $data): Reservation
    {
        return DB::transaction(function () use ($order, $data): Reservation {
            // Material first, then lot: the order issues lock them in, so two requests for the last quantity queue up.
            Material::query()->whereKey($data['material_id'])->lockForUpdate()->firstOrFail();
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            Orders::assertOpen($order);

            $required = collect($order->plan ? Requirements::totals($order->plan) : [])->firstWhere('material_id', (int) $data['material_id']);

            if ($required === null) {
                throw ValidationException::withMessages(['material_id' => 'This material is not in the order plan.']);
            }

            $quantity = ltrim((string) $data['quantity'], '+');
            $already = (string) DB::scalar("select coalesce(sum(quantity), 0)::numeric(20, 4) from reservations where order_id = ? and material_id = ? and status = 'active'", [$order->id, $data['material_id']]);

            if (self::exceeds(self::add($already, $quantity), $required['required'])) {
                throw ValidationException::withMessages(['quantity' => "The plan needs {$required['required']}; {$already} is already reserved."]);
            }

            if (! empty($data['lot_id'])) {
                $lot = Lot::query()->with(['material.category', 'deliveryLine.delivery'])->lockForUpdate()->findOrFail($data['lot_id']);

                if ((int) $lot->material_id !== (int) $data['material_id']) {
                    throw ValidationException::withMessages(['lot_id' => 'This lot is another material.']);
                }

                // The certified-lot lock and the other issue rules apply to a lot reserved by name.
                if (($reason = Store::refusal($lot, $order->load('certifications'), 'section')) !== null) {
                    throw ValidationException::withMessages(['lot_id' => $reason]);
                }

                $free = (string) DB::scalar('select (?::numeric - ?::numeric)::numeric(20, 4)', [self::lotOnHand($lot->id), self::heldOnLotForOthers($lot->id, null)]);

                if (self::exceeds($quantity, $free)) {
                    throw ValidationException::withMessages(['quantity' => "Only {$free} of this lot is free."]);
                }
            }

            $free = self::available((int) $data['material_id']);

            if (self::exceeds($quantity, $free)) {
                throw ValidationException::withMessages(['quantity' => "Only {$free} is available; the rest is on hand but reserved."]);
            }

            return Reservation::query()->create([...$data, 'quantity' => $quantity, 'order_id' => $order->id, 'reserved_by' => Station::actorId()]);
        });
    }

    public static function release(Reservation $reservation): void
    {
        if ($reservation->getAttribute('status') !== 'active') {
            throw ValidationException::withMessages(['status' => 'This reservation is already released.']);
        }

        $reservation->forceFill(['status' => 'released', 'released_at' => now()])->save();
    }

    /** Whatever the order did not use goes back to everyone when it closes or is cancelled. */
    public static function releaseFor(Order $order): void
    {
        Reservation::query()->where('order_id', $order->id)->where('status', 'active')->get()->each(fn (Reservation $r) => self::release($r));
    }

    /**
     * Checks that taking this out of a lot leaves what other orders have reserved. Lock the lot's material first.
     * The order's own reservation is never in its way, so it is used first.
     */
    public static function assertIssuable(Lot $lot, ?int $orderId, string $quantity, string $field): void
    {
        $materialId = (int) $lot->material_id;
        $free = (string) DB::scalar('select (?::numeric - ?::numeric)::numeric(20, 4)', [self::onHand($materialId), self::heldForOthers($materialId, $orderId)]);

        if (self::exceeds($quantity, $free)) {
            throw ValidationException::withMessages([$field => "Only {$free} of this material is free for this order; the rest is reserved for other orders."]);
        }

        $freeLot = (string) DB::scalar('select (?::numeric - ?::numeric)::numeric(20, 4)', [self::lotOnHand($lot->id), self::heldOnLotForOthers($lot->id, $orderId)]);

        if (self::exceeds($quantity, $freeLot)) {
            throw ValidationException::withMessages([$field => "{$lot->number}: only {$freeLot} is free for this order; the rest is reserved for other orders."]);
        }
    }

    private static function exceeds(string $quantity, string $limit): bool
    {
        return (bool) DB::scalar('select ?::numeric > ?::numeric', [$quantity, $limit]);
    }

    private static function add(string $a, string $b): string
    {
        return (string) DB::scalar('select (?::numeric + ?::numeric)::numeric(20, 4)', [$a, $b]);
    }
}
