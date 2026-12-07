<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreOrderRequest;
use App\Http\Requests\Api\V1\UpdateOrderRequest;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Order;
use App\Support\ListQuery;
use App\Support\Lists\OrderList;
use App\Support\Orders;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const DETAIL = ['buyer', 'style', 'lines', 'certifications'];

    /** List orders */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Order::class);

        return OrderResource::collection(OrderList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All orders as id and label, newest first, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', Order::class);

        return response()->json(['data' => Order::query()->orderByDesc('id')->get(['id', 'number'])->map(fn (Order $o) => ['id' => $o->id, 'label' => $o->number])->values()]);
    }

    /** Show an order with its breakdown */
    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load(self::DETAIL));
    }

    /**
     * Create an order
     *
     * The style's bill of materials is copied into the order's plan, so later style edits do not change it.
     */
    public function store(StoreOrderRequest $request): OrderResource
    {
        $order = Orders::create(Arr::except($request->validated(), 'certification_ids'), array_values((array) $request->validated('certification_ids', [])));

        return new OrderResource($order->load(self::DETAIL));
    }

    /** Update an order */
    public function update(UpdateOrderRequest $request, Order $order): OrderResource
    {
        $certifications = $request->has('certification_ids') ? array_values((array) $request->validated('certification_ids', [])) : null;
        Orders::update($order, Arr::except($request->validated(), 'certification_ids'), $certifications);

        return new OrderResource($order->refresh()->load(self::DETAIL));
    }

    /** Delete a draft or cancelled order */
    public function destroy(Order $order): Response
    {
        Gate::authorize('delete', $order);

        if (! in_array($order->status, ['draft', 'cancelled'], true)) {
            throw ValidationException::withMessages(['status' => 'Only a draft or cancelled order can be deleted.']);
        }

        $order->delete();

        return response()->noContent();
    }
}
