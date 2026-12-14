<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Support\ListQuery;
use App\Support\Purchasing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PurchaseOrderController extends Controller
{
    private const DETAIL = ['supplier', 'requisition', 'order', 'decider', 'lines.material.unit', 'lines.certification', 'deliveries'];

    /** List purchase orders */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PurchaseOrder::class);
        $query = ListQuery::apply(PurchaseOrder::query()->with(['supplier', 'order']), $request, search: ['number', 'note'], sortable: ['id', 'number', 'order_date', 'expected_date'], filters: [
            'status' => fn (Builder $q, string $value) => $q->where('status', $value),
            'supplier_id' => fn (Builder $q, string $value) => $q->where('supplier_id', (int) $value),
        ], default: '-id');

        return PurchaseOrderResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a purchase order with lines, what has arrived, and its check-ins */
    public function show(PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        Gate::authorize('view', $purchaseOrder);

        return new PurchaseOrderResource($purchaseOrder->load(self::DETAIL));
    }

    /**
     * Create a purchase order
     *
     * With `requisition_id` the approved requisition's lines are copied; enter the prices afterwards.
     */
    public function store(Request $request): PurchaseOrderResource
    {
        Gate::authorize('create', PurchaseOrder::class);
        $data = $request->validate([...$this->rules(), 'requisition_id' => ['sometimes', 'nullable', 'integer', 'exists:requisitions,id']]);

        return new PurchaseOrderResource(Purchasing::createOrder($data)->load(self::DETAIL));
    }

    /** Update a draft purchase order */
    public function update(Request $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        Gate::authorize('update', $purchaseOrder);
        Purchasing::assertDraft($purchaseOrder);
        $purchaseOrder->update($request->validate(array_map(fn (array $r) => ['sometimes', ...$r], $this->rules())));

        return new PurchaseOrderResource($purchaseOrder->load(self::DETAIL));
    }

    /** Save the lines of a draft purchase order. Prices are integer paisa per stock unit. */
    public function lines(Request $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        Gate::authorize('update', $purchaseOrder);
        $lines = $request->validate([
            'lines' => ['present', 'array', 'max:300'],
            'lines.*.material_id' => ['required', 'integer', 'exists:materials,id'],
            'lines.*.certification_id' => ['nullable', 'integer', 'exists:certifications,id'],
            'lines.*.quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'lt:100000000'],
            'lines.*.unit_price' => ['required', 'integer', 'between:0,1000000000'],
        ])['lines'];
        Purchasing::setLines($purchaseOrder, array_values($lines));

        return new PurchaseOrderResource($purchaseOrder->load(self::DETAIL));
    }

    /** Submit, approve, send back, cancel or close */
    public function status(Request $request, PurchaseOrder $purchaseOrder): PurchaseOrderResource
    {
        $status = (string) $request->validate(['status' => ['required', 'string']])['status'];
        // An approver may also send a submitted order back to draft.
        $approving = $status === 'approved' || ($status === 'draft' && Gate::allows('purchase_orders.approve'));
        $approving ? Gate::authorize('purchase_orders.approve') : Gate::authorize('update', $purchaseOrder);
        Purchasing::moveOrder($purchaseOrder, $status);

        return new PurchaseOrderResource($purchaseOrder->load(self::DETAIL));
    }

    /** Delete a draft purchase order */
    public function destroy(PurchaseOrder $purchaseOrder): Response
    {
        Gate::authorize('delete', $purchaseOrder);
        Purchasing::assertDraft($purchaseOrder);
        $purchaseOrder->delete();

        return response()->noContent();
    }

    /** @return array<string, list<mixed>> */
    private function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'order_date' => ['required', 'date_format:Y-m-d'],
            'expected_date' => ['nullable', 'date_format:Y-m-d'],
            'ownership' => ['sometimes', Rule::in(['own', 'buyer_nominated'])],
            'note' => ['nullable', 'string', 'max:500'],
            'currency' => ['sometimes', 'string', Rule::in(config('inventory.currencies'))],
            'exchange_rate' => [Rule::requiredIf(fn () => request()->input('currency', 'BDT') !== 'BDT'), 'nullable', 'numeric', 'gt:0', 'max:100000'],
            'payment_terms_days' => ['nullable', 'integer', 'between:0,365'],
        ];
    }
}
