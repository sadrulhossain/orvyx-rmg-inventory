<?php

namespace App\Support;

use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\Inspection;
use App\Models\Invoice;
use App\Models\Lot;
use App\Models\PurchaseOrder;
use App\Models\SupplierReturn;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Goods in: check-in (waits for approval), approval (creates lots and ledger receipts), inspection and return.
 * Damaged quantity is recorded but never enters stock, so the supplier's replacement can be checked in again.
 */
final class Receiving
{
    /**
     * @param  array<string, mixed>  $data  validated check-in: header, optional invoice_* keys and `lines`
     */
    public static function checkIn(array $data): Delivery
    {
        return DB::transaction(function () use ($data): Delivery {
            $order = isset($data['purchase_order_id']) ? PurchaseOrder::query()->lockForUpdate()->findOrFail($data['purchase_order_id']) : null;

            if ($order !== null) {
                self::assertReceivable($order);
            } elseif (empty($data['buyer_id'])) {
                throw ValidationException::withMessages(['purchase_order_id' => 'Choose a purchase order, or the buyer for free-issue goods.']);
            }

            $lines = self::prepare($order, array_values($data['lines']));
            $supplierId = $order?->supplier_id;

            $delivery = new Delivery([
                'purchase_order_id' => $order?->id,
                'supplier_id' => $supplierId,
                'buyer_id' => $order === null ? $data['buyer_id'] : null,
                'invoice_id' => $supplierId === null ? null : self::invoice((int) $supplierId, $data, $order->currency ?? 'BDT')?->id,
                'challan_number' => $data['challan_number'] ?? null,
                'received_date' => $data['received_date'],
                'note' => $data['note'] ?? null,
            ]);
            $delivery->forceFill(['number' => Documents::number('GRN', 'delivery_numbers'), 'status' => 'pending', 'received_by' => Station::actorId()])->save();

            foreach ($lines as $line) {
                $delivery->lines()->create($line);
            }

            Documents::askApproval('deliveries', 'delivery.pending', (string) $delivery->getAttribute('number'), "/deliveries/{$delivery->id}");

            return $delivery;
        });
    }

    /** Approving creates a lot per accepted line and posts it to the ledger; rejecting leaves stock untouched. */
    public static function decide(Delivery $delivery, string $to): void
    {
        DB::transaction(function () use ($delivery, $to): void {
            $delivery = Delivery::query()->lockForUpdate()->findOrFail($delivery->id);
            $order = $delivery->purchase_order_id === null ? null : PurchaseOrder::query()->lockForUpdate()->findOrFail($delivery->purchase_order_id);

            if ($to === 'approved' && $order !== null) {
                self::assertReceivable($order);
            }

            Documents::move($delivery, 'delivery', 'deliveries', $to, ['approved', 'rejected']);

            if ($to !== 'approved') {
                return;
            }

            foreach ($delivery->lines()->with('purchaseOrderLine')->get() as $line) {
                self::receive($delivery, $order, $line);
            }

            if ($order !== null) {
                Purchasing::refreshStatus($order);
            }
        });
    }

    /** @param  array<string, mixed>  $data */
    public static function inspect(Lot $lot, array $data): Inspection
    {
        return DB::transaction(function () use ($lot, $data): Inspection {
            $inspection = $lot->inspections()->create([...$data, 'inspected_by' => Station::actorId()]);
            $lot->forceFill(['inspection_result' => $data['result']])->save();

            return $inspection;
        });
    }

    /** @param  array{location_id: int, quantity: string, returned_date: string, reason: string}  $data */
    public static function returnToSupplier(Lot $lot, array $data): SupplierReturn
    {
        return DB::transaction(function () use ($lot, $data): SupplierReturn {
            $lot = Lot::query()->lockForUpdate()->findOrFail($lot->id);

            if ($lot->supplier_id === null) {
                throw ValidationException::withMessages(['quantity' => 'This lot did not come from a supplier.']);
            }

            if (! Stock::holds($lot, (int) $data['location_id'], $data['quantity'])) {
                throw ValidationException::withMessages(['quantity' => 'The lot does not hold that much at this location.']);
            }

            $return = $lot->returns()->create([...$data, 'number' => Documents::number('RTS', 'return_numbers'), 'returned_by' => Station::actorId()]);
            Stock::post('supplier_return', $lot, (int) $data['location_id'], $data['quantity'], $data['returned_date'], $return);
            Stock::warnIfLow($lot->material_id, $data['quantity']);

            $order = $lot->deliveryLine?->delivery?->purchaseOrder;

            if ($order !== null) {
                Purchasing::refreshStatus($order);
            }

            return $return;
        });
    }

    private static function assertReceivable(PurchaseOrder $order): void
    {
        if (! in_array($order->getAttribute('status'), ['approved', 'partly_received'], true)) {
            throw ValidationException::withMessages(['purchase_order_id' => 'Goods can be received only against an approved purchase order.']);
        }
    }

    /**
     * Ties each line to its purchase order line and refuses more than that line still has room for.
     *
     * @param  list<array<string, mixed>>  $lines
     * @return list<array<string, mixed>>
     */
    private static function prepare(?PurchaseOrder $order, array $lines): array
    {
        $progress = $order === null ? [] : Purchasing::progress($order);
        $ordered = $order?->lines()->get()->keyBy('id');
        $asked = [];

        foreach ($lines as $i => &$line) {
            $line['damaged_quantity'] ??= '0';

            if ($order === null) {
                $line['purchase_order_line_id'] = null;

                if (empty($line['material_id'])) {
                    throw ValidationException::withMessages(["lines.{$i}.material_id" => 'Choose the material.']);
                }

                continue;
            }

            $source = $ordered?->get((int) ($line['purchase_order_line_id'] ?? 0));

            if ($source === null) {
                throw ValidationException::withMessages(["lines.{$i}.purchase_order_line_id" => 'This line is not on the purchase order.']);
            }

            $line['material_id'] = $source->material_id;
            $line['certification_id'] ??= $source->certification_id;
            $asked[$source->id][] = (string) $line['quantity'];

            // Two delivery lines (two rolls, two shades) may share one order line, so their sum is checked.
            $placeholders = implode(' + ', array_fill(0, count($asked[$source->id]), '?::numeric'));

            if (DB::scalar("select ({$placeholders}) > ?::numeric", [...$asked[$source->id], $progress[$source->id]['room']])) {
                throw ValidationException::withMessages(["lines.{$i}.quantity" => "Only {$progress[$source->id]['room']} more can be received on this order line."]);
            }
        }

        return $lines;
    }

    /** @param  array<string, mixed>  $data */
    private static function invoice(int $supplierId, array $data, string $currency): ?Invoice
    {
        if (empty($data['invoice_number'])) {
            return null;
        }

        return Invoice::query()->where('supplier_id', $supplierId)->whereRaw('lower(number) = ?', [mb_strtolower($data['invoice_number'])])->first()
            ?? Invoice::query()->create([
                'supplier_id' => $supplierId,
                'number' => $data['invoice_number'],
                'invoice_date' => $data['invoice_date'] ?? $data['received_date'],
                'amount' => $data['invoice_amount'] ?? 0,
                'currency' => $currency,
            ]);
    }

    /** The line's price in paisa of BDT: stock and its value are always BDT, whatever currency the order is in. */
    private static function takaPrice(DeliveryLine $line, ?PurchaseOrder $order): int
    {
        $price = (int) ($line->purchaseOrderLine->unit_price ?? 0);

        return $order === null || $order->currency === 'BDT' ? $price : (int) round($price * (float) $order->exchange_rate);
    }

    private static function receive(Delivery $delivery, ?PurchaseOrder $order, DeliveryLine $line): void
    {
        if (! preg_match('/[1-9]/', (string) $line->quantity)) {
            return; // everything on this line was refused
        }

        $lot = Lot::query()->create([
            'number' => Documents::number('LOT', 'lot_numbers'),
            'material_id' => $line->material_id,
            'delivery_line_id' => $line->id,
            'supplier_id' => $delivery->supplier_id,
            'order_id' => $order?->order_id,
            'ownership' => $order === null ? 'free_issue' : $order->ownership,
            'shade_lot' => $line->shade_lot,
            'certification_id' => $line->certification_id,
            'certificate_number' => $line->certificate_number,
            'unit_price' => self::takaPrice($line, $order),
            'received_date' => $delivery->received_date->toDateString(),
        ]);

        Stock::post('receipt', $lot, (int) $line->location_id, (string) $line->quantity, $delivery->received_date->toDateString(), $delivery);
    }
}
