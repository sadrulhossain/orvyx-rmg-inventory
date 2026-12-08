<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\IssueRequestResource;
use App\Http\Resources\Api\V1\IssueResource;
use App\Models\IssueRequest;
use App\Support\ListQuery;
use App\Support\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class IssueRequestController extends Controller
{
    private const DETAIL = ['order', 'requester', 'decider', 'issue', 'lines.material.unit'];

    /** List issue requests */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', IssueRequest::class);
        $query = ListQuery::apply(IssueRequest::query()->with(['order', 'requester']), $request, search: ['number', 'destination'], sortable: ['id', 'number', 'needed_by'], filters: [
            'status' => fn (Builder $q, string $value) => $q->where('status', $value),
        ], default: '-id');

        return IssueRequestResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show an issue request with its lines */
    public function show(IssueRequest $issueRequest): IssueRequestResource
    {
        Gate::authorize('view', $issueRequest);

        return new IssueRequestResource($issueRequest->load(self::DETAIL));
    }

    /** Create an issue request */
    public function store(Request $request): IssueRequestResource
    {
        Gate::authorize('create', IssueRequest::class);

        return new IssueRequestResource(Store::createRequest($request->validate($this->rules('required')))->load(self::DETAIL));
    }

    /** Update a draft issue request */
    public function update(Request $request, IssueRequest $issueRequest): IssueRequestResource
    {
        Gate::authorize('update', $issueRequest);
        Store::updateRequest($issueRequest, $request->validate($this->rules('sometimes')));

        return new IssueRequestResource($issueRequest->load(self::DETAIL));
    }

    /** Save the lines of a draft issue request */
    public function lines(Request $request, IssueRequest $issueRequest): IssueRequestResource
    {
        Gate::authorize('update', $issueRequest);
        $lines = $request->validate([
            'lines' => ['present', 'array', 'max:300'],
            'lines.*.material_id' => ['required', 'integer', 'distinct', 'exists:materials,id'],
            'lines.*.quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'lt:10000000000'],
        ])['lines'];
        Store::setLines($issueRequest, array_values($lines));

        return new IssueRequestResource($issueRequest->load(self::DETAIL));
    }

    /** Submit, approve, reject or cancel */
    public function status(Request $request, IssueRequest $issueRequest): IssueRequestResource
    {
        $status = (string) $request->validate(['status' => ['required', 'string']])['status'];
        // Approvers need not be able to edit: approving and rejecting have their own permission.
        in_array($status, ['approved', 'rejected'], true) ? Gate::authorize('issue_requests.approve') : Gate::authorize('update', $issueRequest);
        Store::moveRequest($issueRequest, $status);

        return new IssueRequestResource($issueRequest->load(self::DETAIL));
    }

    /**
     * Lots that could fill this request
     *
     * A lot with a `refusal` may not be issued to it.
     *
     * @return array{data: list<array{lot_id: int, lot: string, material_id: int, location_id: int, location: string, quantity: string, shade_lot: string|null, certification: string|null, refusal: string|null}>}
     */
    public function available(IssueRequest $issueRequest): array
    {
        Gate::authorize('issues.create');

        return ['data' => Store::available($issueRequest)];
    }

    /** Issue the goods of an approved request */
    public function issue(Request $request, IssueRequest $issueRequest): IssueResource
    {
        Gate::authorize('issues.create');
        /** @var array{issued_date: string, note?: string|null, lines: array<array{lot_id: int, location_id: int, quantity: string}>} $data */
        $data = $request->validate([
            'issued_date' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1', 'max:300'],
            'lines.*.lot_id' => ['required', 'integer', 'exists:lots,id'],
            'lines.*.location_id' => ['required', 'integer', 'exists:locations,id'],
            'lines.*.quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'lt:100000000'],
        ]);
        $data['lines'] = array_values($data['lines']);

        return new IssueResource(Store::issue($issueRequest, $data)->load(IssueController::DETAIL));
    }

    /** Delete a draft issue request */
    public function destroy(IssueRequest $issueRequest): Response
    {
        Gate::authorize('delete', $issueRequest);
        Store::assertDraft($issueRequest);
        $issueRequest->delete();

        return response()->noContent();
    }

    /** @return array<string, list<mixed>> */
    private function rules(string $presence): array
    {
        return [
            'order_id' => ['sometimes', 'nullable', 'integer', 'exists:orders,id'],
            'destination_type' => [$presence, Rule::in(array_keys((array) config('inventory.issue_destinations')))],
            'destination' => [$presence, 'string', 'max:80'],
            'needed_by' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'note' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
