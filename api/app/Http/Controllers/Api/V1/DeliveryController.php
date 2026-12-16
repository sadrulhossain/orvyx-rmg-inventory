<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\DeliveryResource;
use App\Models\Buyer;
use App\Models\Delivery;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Support\ListQuery;
use App\Support\Purchasing;
use App\Support\Receiving;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DeliveryController extends Controller
{
    private const DETAIL = ['supplier', 'buyer', 'purchaseOrder', 'invoice', 'receiver', 'decider', 'lines.material.unit', 'lines.location', 'lines.certification', 'lines.lot'];

    /** List check-ins */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Delivery::class);
        $query = ListQuery::apply(Delivery::query()->with(['supplier', 'buyer', 'purchaseOrder']), $request, search: ['number', 'challan_number'], sortable: ['id', 'number', 'received_date'], filters: [
            'status' => fn (Builder $q, string $value) => $q->where('status', $value),
        ], default: '-id');

        return DeliveryResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** What the check-in screen chooses from: purchase orders still waiting for goods (without prices) and buyers for free issue */
    public function openOrders(): JsonResponse
    {
        Gate::authorize('create', Delivery::class);
        $orders = PurchaseOrder::query()->whereIn('status', ['approved', 'partly_received'])->with(['supplier', 'lines.material.unit'])->orderBy('number')->get();

        return response()->json(['data' => $orders->map(function (PurchaseOrder $order) {
            $progress = Purchasing::progress($order);

            return [
                'id' => $order->id,
                'number' => $order->getAttribute('number'),
                'supplier' => $order->supplier?->name,
                'currency' => $order->currency,
                'lines' => $order->lines->map(fn (PurchaseOrderLine $line) => [
                    'id' => $line->id,
                    'material' => $line->material?->code.' - '.$line->material?->name,
                    'unit' => $line->material?->unit?->code,
                    'ordered' => $line->quantity,
                    'outstanding' => $progress[$line->id]['outstanding'] ?? '0.0000',
                ])->all(),
            ];
        })->all(), 'buyers' => Buyer::query()->orderBy('name')->get()->map(fn (Buyer $b) => ['id' => $b->id, 'label' => $b->name])->all()]);
    }

    /** Show a check-in */
    public function show(Delivery $delivery): DeliveryResource
    {
        Gate::authorize('view', $delivery);

        return new DeliveryResource($delivery->load(self::DETAIL));
    }

    /**
     * Check goods in
     *
     * Nothing enters stock until it is approved. `quantity` is the good quantity; `damaged_quantity` is recorded and refused.
     */
    public function store(Request $request): DeliveryResource
    {
        Gate::authorize('create', Delivery::class);
        $quantity = ['numeric', 'decimal:0,4', 'gte:0', 'lt:100000000'];
        $data = $request->validate([
            'purchase_order_id' => ['nullable', 'integer', 'exists:purchase_orders,id'],
            'buyer_id' => ['nullable', 'integer', 'exists:buyers,id'],
            'challan_number' => ['nullable', 'string', 'max:60'],
            'received_date' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:500'],
            'invoice_number' => ['nullable', 'string', 'max:60'],
            'invoice_date' => ['nullable', 'date_format:Y-m-d'],
            'invoice_amount' => ['nullable', 'integer', 'between:0,100000000000000'],
            'lines' => ['required', 'array', 'min:1', 'max:300'],
            'lines.*.purchase_order_line_id' => ['nullable', 'integer'],
            'lines.*.material_id' => ['nullable', 'integer', 'exists:materials,id'],
            'lines.*.location_id' => ['required', 'integer', 'exists:locations,id'],
            'lines.*.quantity' => ['required', ...$quantity],
            'lines.*.damaged_quantity' => ['nullable', ...$quantity],
            'lines.*.shade_lot' => ['nullable', 'string', 'max:40'],
            'lines.*.certification_id' => ['nullable', 'integer', 'exists:certifications,id'],
            'lines.*.certificate_number' => ['nullable', 'string', 'max:80'],
        ]);

        foreach ($data['lines'] as $i => $line) {
            if (! preg_match('/[1-9]/', $line['quantity'].($line['damaged_quantity'] ?? ''))) {
                throw ValidationException::withMessages(["lines.{$i}.quantity" => 'Enter what arrived.']);
            }
        }

        return new DeliveryResource(Receiving::checkIn($data)->load(self::DETAIL));
    }

    /** Approve (goods enter stock) or reject a check-in */
    public function status(Request $request, Delivery $delivery): DeliveryResource
    {
        Gate::authorize('deliveries.approve');
        $status = (string) $request->validate(['status' => ['required', 'in:approved,rejected']])['status'];
        Receiving::decide($delivery, $status);

        return new DeliveryResource($delivery->refresh()->load(self::DETAIL));
    }

    /** Delete a check-in that is still pending */
    public function destroy(Delivery $delivery): Response
    {
        Gate::authorize('delete', $delivery);

        if ($delivery->getAttribute('status') !== 'pending') {
            throw ValidationException::withMessages(['status' => 'Only a pending check-in can be deleted.']);
        }

        $delivery->delete();

        return response()->noContent();
    }
}
