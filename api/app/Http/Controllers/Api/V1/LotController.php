<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LotResource;
use App\Models\Lot;
use App\Support\ListQuery;
use App\Support\Receiving;
use App\Support\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LotController extends Controller
{
    private const DETAIL = ['material.unit', 'supplier', 'order', 'certification', 'inspections.inspector', 'returns.location', 'entries.location'];

    /** List lots with what they still hold */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Lot::class);
        $query = ListQuery::apply(Lot::query()->with(['material.unit', 'supplier'])->withSum('entries', 'quantity'), $request, search: ['number', 'shade_lot', 'certificate_number'], sortable: ['id', 'number', 'received_date'], filters: [
            'inspection' => fn (Builder $q, string $value) => $value === 'none' ? $q->whereNull('inspection_result') : $q->where('inspection_result', $value),
            'material_id' => fn (Builder $q, string $value) => $q->where('material_id', (int) $value),
        ], default: '-id');

        return LotResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a lot: balances by location, inspections, returns and ledger */
    public function show(Lot $lot): LotResource
    {
        Gate::authorize('view', $lot);

        return new LotResource($lot->load(self::DETAIL)->loadSum('entries', 'quantity'));
    }

    /** Record an inspection; the latest result is the lot's */
    public function inspect(Request $request, Lot $lot): LotResource
    {
        Gate::authorize('lots.inspect');
        Receiving::inspect($lot, $request->validate([
            'inspected_date' => ['required', 'date_format:Y-m-d'],
            'result' => ['required', Rule::in(array_keys((array) config('inventory.inspection_results')))],
            'inspected_quantity' => ['nullable', 'numeric', 'decimal:0,4', 'gt:0', 'lt:100000000'],
            'defect_points' => ['nullable', 'integer', 'between:0,100000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]));

        return $this->show($lot->refresh());
    }

    /** Move goods of this lot to another location */
    public function transfer(Request $request, Lot $lot): LotResource
    {
        Gate::authorize('stock.transfer');
        /** @var array{from_location_id: int, to_location_id: int, quantity: string, transferred_date: string, note?: string|null} $data */
        $data = $request->validate([
            'from_location_id' => ['required', 'integer', 'exists:locations,id'],
            'to_location_id' => ['required', 'integer', 'different:from_location_id', Rule::exists('locations', 'id')->where('active', true)],
            'quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'lt:100000000'],
            'transferred_date' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        Store::transfer($lot, $data);

        return $this->show($lot->refresh());
    }

    /** Send goods from this lot back to the supplier */
    public function giveBack(Request $request, Lot $lot): LotResource
    {
        Gate::authorize('lots.return');
        /** @var array{location_id: int, quantity: string, returned_date: string, reason: string} $data */
        $data = $request->validate([
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'lt:100000000'],
            'returned_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        Receiving::returnToSupplier($lot, $data);

        return $this->show($lot->refresh());
    }
}
