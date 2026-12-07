<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BomLineResource;
use App\Models\Batch;
use App\Models\Order;
use App\Models\OrderPlan;
use App\Models\PlanMaterial;
use App\Support\Bom;
use App\Support\Orders;
use App\Support\Requirements;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OrderPlanController extends Controller
{
    /** Show an order's plan: key dates, materials with required quantities, totals and batches */
    public function show(Order $order): JsonResponse
    {
        return $this->respond($order);
    }

    /** Update the key dates */
    public function update(Request $request, Order $order): JsonResponse
    {
        Orders::assertOpen($order);
        $this->plan($order)->update($request->validate([
            'materials_due' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'production_start' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'production_end' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ]));

        return $this->respond($order);
    }

    /** Save the order's own materials list */
    public function materials(Request $request, Order $order): JsonResponse
    {
        Orders::assertOpen($order);
        $validator = Validator::make($request->all(), Bom::rules());
        $validator->after(Bom::noRepeats(...));

        /** @var list<array<string, mixed>> $lines */
        $lines = array_values((array) $validator->validate()['lines']);
        Bom::sync($this->plan($order)->materials(), $lines);

        return $this->respond($order);
    }

    /** Replace the order's materials with the style's current bill of materials */
    public function copy(Order $order): JsonResponse
    {
        Orders::assertOpen($order);
        Orders::copyBom($order);

        return $this->respond($order);
    }

    /** Split the breakdown into batches, replacing the current ones */
    public function batches(Request $request, Order $order): JsonResponse
    {
        Orders::assertOpen($order);
        $input = $request->validate(['count' => ['sometimes', 'integer', 'between:1,500']]);
        Orders::makeBatches($order, (int) ($input['count'] ?? config('inventory.default_batches')));

        return $this->respond($order);
    }

    /** Record a batch's shade lot */
    public function batch(Request $request, Order $order, Batch $batch): JsonResponse
    {
        Orders::assertOpen($order);
        abort_unless($batch->order_plan_id === $this->plan($order)->id, 404);
        $batch->update($request->validate(['shade_lot' => ['present', 'nullable', 'string', 'max:40']]));

        return $this->respond($order);
    }

    private function plan(Order $order): OrderPlan
    {
        return $order->plan()->firstOrCreate();
    }

    private function respond(Order $order): JsonResponse
    {
        $plan = $this->plan($order)->load(['materials.material.unit', 'materials.colour', 'materials.size', 'batches.colour', 'batches.size']);
        $figures = Requirements::lines($plan);

        return response()->json(['data' => [
            'order' => [
                'id' => $order->id,
                'number' => $order->number,
                'status' => $order->status,
                'buyer' => $order->buyer?->name,
                'style' => $order->style?->code,
                'ship_date' => $order->ship_date?->toDateString(),
                'total_quantity' => (int) $order->lines()->sum('quantity'),
            ],
            'materials_due' => $plan->materials_due?->toDateString(),
            'production_start' => $plan->production_start?->toDateString(),
            'production_end' => $plan->production_end?->toDateString(),
            'materials' => $plan->materials->map(fn (PlanMaterial $line) => [
                ...(new BomLineResource($line))->resolve(),
                ...($figures[$line->id] ?? ['pieces' => 0, 'required' => '0.0000']),
            ])->all(),
            'totals' => Requirements::totals($plan),
            'batches' => $plan->batches->map(fn (Batch $b) => [
                'id' => $b->id,
                'number' => $b->number,
                'colour' => $b->colour?->name,
                'size' => $b->size?->name,
                'quantity' => $b->quantity,
                'shade_lot' => $b->shade_lot,
            ])->all(),
        ]]);
    }
}
