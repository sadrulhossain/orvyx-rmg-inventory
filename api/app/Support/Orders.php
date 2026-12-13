<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The order rules, in one place. */
final class Orders
{
    public static function assertOpen(Order $order): void
    {
        if ($order->isLocked()) {
            throw ValidationException::withMessages(['status' => "A {$order->status} order cannot be changed."]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<int>  $certifications
     */
    public static function create(array $attributes, array $certifications): Order
    {
        return DB::transaction(function () use ($attributes, $certifications): Order {
            $order = Order::query()->create($attributes)->refresh();
            self::syncCertifications($order, $certifications);
            self::copyBom($order);

            return $order;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<int>|null  $certifications  null = leave as they are
     */
    public static function update(Order $order, array $attributes, ?array $certifications): void
    {
        DB::transaction(function () use ($order, $attributes, $certifications): void {
            $order->update($attributes);

            if ($certifications !== null) {
                self::syncCertifications($order, $certifications);
            }

            if ($order->wasChanged('style_id')) {
                self::copyBom($order);
            }
        });
    }

    /** The order takes its own copy of the style's bill of materials. */
    public static function copyBom(Order $order): void
    {
        $lines = $order->style()->sole()->bomLines()->get()
            ->map(fn ($line) => $line->only(['material_id', 'colour_id', 'size_id', 'consumption', 'wastage_percent']))
            ->all();

        Bom::sync($order->plan()->firstOrCreate()->materials(), array_values($lines));
    }

    /** @param  list<array{colour_id: int, size_id: int, quantity: int}>  $lines */
    public static function syncLines(Order $order, array $lines): void
    {
        $wanted = [];

        foreach ($lines as $line) {
            $key = "{$line['colour_id']}-{$line['size_id']}";

            if (isset($wanted[$key])) {
                throw ValidationException::withMessages(['lines' => 'A colour and size appears twice.']);
            }

            $wanted[$key] = $line;
        }

        if ($wanted === [] && $order->status !== 'draft') {
            throw ValidationException::withMessages(['lines' => 'A confirmed order needs at least one quantity.']);
        }

        DB::transaction(function () use ($order, $wanted): void {
            $existing = $order->lines()->get()->keyBy(fn ($row) => "{$row->colour_id}-{$row->size_id}");
            $existing->diffKeys($wanted)->each->delete();

            foreach ($wanted as $key => $line) {
                $row = $existing->get($key);
                $row ? $row->update($line) : $order->lines()->create($line);
            }
        });
    }

    public static function setStatus(Order $order, string $status): void
    {
        if ($status === 'confirmed' && $order->lines()->doesntExist()) {
            throw ValidationException::withMessages(['status' => 'Add the colour and size quantities before confirming.']);
        }

        DB::transaction(function () use ($order, $status): void {
            $order->forceFill(['status' => $status])->save();

            // What the order did not use goes back to every other order.
            if (in_array($status, ['closed', 'cancelled'], true)) {
                Reservations::releaseFor($order);
            }
        });
    }

    public static function makeBatches(Order $order, int $count): void
    {
        $lines = array_values($order->lines()->get()->map(fn ($l) => ['colour_id' => $l->colour_id, 'size_id' => $l->size_id, 'quantity' => $l->quantity])->all());

        if ($lines === []) {
            throw ValidationException::withMessages(['count' => 'Add the colour and size quantities first.']);
        }

        $plan = $order->plan()->firstOrCreate();

        if ($plan->batches()->whereNotNull('shade_lot')->exists()) {
            throw ValidationException::withMessages(['count' => 'Some batches already have a shade lot. Clear those before splitting again.']);
        }

        DB::transaction(function () use ($plan, $lines, $count): void {
            $plan->batches()->get()->each->delete();

            foreach (BatchSplitter::split($lines, $count) as $batch) {
                $plan->batches()->create($batch);
            }
        });
    }

    /** @param  list<int>  $ids */
    private static function syncCertifications(Order $order, array $ids): void
    {
        $ids = array_map(intval(...), $ids);
        sort($ids);
        $old = $order->certifications()->pluck('certifications.id')->sort()->values()->all();

        if ($old === $ids) {
            return;
        }

        $order->certifications()->sync($ids);
        Audit::record('certifications_changed', $order, ['certification_ids' => $old], ['certification_ids' => $ids]);
    }
}
