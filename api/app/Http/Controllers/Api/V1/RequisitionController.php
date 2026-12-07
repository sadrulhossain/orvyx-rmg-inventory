<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\RequisitionResource;
use App\Models\Requisition;
use App\Support\ListQuery;
use App\Support\Purchasing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class RequisitionController extends Controller
{
    private const DETAIL = ['order', 'requester', 'decider', 'lines.material.unit'];

    /** List requisitions */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Requisition::class);
        $query = ListQuery::apply(Requisition::query()->with(['order', 'requester']), $request, search: ['number', 'note'], sortable: ['id', 'number', 'needed_by'], filters: [
            'status' => fn (Builder $q, string $value) => $q->where('status', $value),
        ], default: '-id');

        return RequisitionResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a requisition with its lines */
    public function show(Requisition $requisition): RequisitionResource
    {
        Gate::authorize('view', $requisition);

        return new RequisitionResource($requisition->load(self::DETAIL));
    }

    /**
     * Create a requisition
     *
     * With `from_order` it starts with the quantities the order's plan requires.
     */
    public function store(Request $request): RequisitionResource
    {
        Gate::authorize('create', Requisition::class);
        $data = $request->validate([...$this->rules(), 'from_order' => ['sometimes', 'boolean']]);
        $fromOrder = (bool) ($data['from_order'] ?? false);
        unset($data['from_order']);

        if ($fromOrder) {
            $request->validate(['order_id' => ['required']]);
        }

        return new RequisitionResource(Purchasing::createRequisition($data, $fromOrder)->load(self::DETAIL));
    }

    /** Update a draft requisition */
    public function update(Request $request, Requisition $requisition): RequisitionResource
    {
        Gate::authorize('update', $requisition);
        Purchasing::assertDraft($requisition);
        $requisition->update($request->validate($this->rules()));

        return new RequisitionResource($requisition->load(self::DETAIL));
    }

    /** Save the lines of a draft requisition */
    public function lines(Request $request, Requisition $requisition): RequisitionResource
    {
        Gate::authorize('update', $requisition);
        $lines = $request->validate([
            'lines' => ['present', 'array', 'max:300'],
            'lines.*.material_id' => ['required', 'integer', 'distinct', 'exists:materials,id'],
            'lines.*.quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'lt:10000000000'],
        ])['lines'];
        Purchasing::setLines($requisition, array_values($lines));

        return new RequisitionResource($requisition->load(self::DETAIL));
    }

    /** Submit, approve, reject or cancel */
    public function status(Request $request, Requisition $requisition): RequisitionResource
    {
        $status = (string) $request->validate(['status' => ['required', 'string']])['status'];
        // Approvers need not be able to edit: approving and rejecting have their own permission.
        in_array($status, ['approved', 'rejected'], true) ? Gate::authorize('requisitions.approve') : Gate::authorize('update', $requisition);
        Purchasing::moveRequisition($requisition, $status);

        return new RequisitionResource($requisition->load(self::DETAIL));
    }

    /** Delete a draft requisition */
    public function destroy(Requisition $requisition): Response
    {
        Gate::authorize('delete', $requisition);
        Purchasing::assertDraft($requisition);
        $requisition->delete();

        return response()->noContent();
    }

    /** @return array<string, list<mixed>> */
    private function rules(): array
    {
        return [
            'order_id' => ['sometimes', 'nullable', 'integer', 'exists:orders,id'],
            'needed_by' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'note' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
