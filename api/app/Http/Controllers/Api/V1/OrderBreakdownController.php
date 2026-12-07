<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Order;
use App\Support\Orders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OrderBreakdownController extends Controller
{
    /**
     * Save the colour and size breakdown
     *
     * Send every line: lines left out are removed.
     */
    public function lines(Request $request, Order $order): OrderResource
    {
        Gate::authorize('update', $order);
        Orders::assertOpen($order);

        /** @var list<array{colour_id: int, size_id: int, quantity: int}> $lines */
        $lines = $request->validate([
            'lines' => ['present', 'array', 'max:500'],
            'lines.*.colour_id' => ['required', 'integer', 'exists:colours,id'],
            'lines.*.size_id' => ['required', 'integer', 'exists:sizes,id'],
            'lines.*.quantity' => ['required', 'integer', 'between:1,10000000'],
        ])['lines'];
        Orders::syncLines($order, $lines);

        return new OrderResource($order->load(['buyer', 'style', 'lines', 'certifications']));
    }

    /** Move an order to another status */
    public function status(Request $request, Order $order): OrderResource
    {
        Gate::authorize('update', $order);
        $status = $request->validate(['status' => ['required', Rule::in($order->nextStatuses())]])['status'];
        Orders::setStatus($order, (string) $status);

        return new OrderResource($order->load(['buyer', 'style', 'lines', 'certifications']));
    }
}
