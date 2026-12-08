<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AdjustmentResource;
use App\Models\Adjustment;
use App\Support\ListQuery;
use App\Support\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AdjustmentController extends Controller
{
    private const DETAIL = ['lot.material.unit', 'location', 'requester', 'decider'];

    /** List adjustments and damage write-offs */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Adjustment::class);
        $query = ListQuery::apply(Adjustment::query()->with(self::DETAIL), $request, search: ['number', 'reason'], sortable: ['id', 'number', 'adjusted_date'], filters: [
            'status' => fn (Builder $q, string $value) => $q->where('status', $value),
        ], default: '-id');

        return AdjustmentResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /**
     * Record an adjustment or damage
     *
     * An `adjustment` quantity is signed (negative takes out); `damage` is written off. Stock changes on approval.
     */
    public function store(Request $request): AdjustmentResource
    {
        Gate::authorize('create', Adjustment::class);
        $data = $request->validate([
            'type' => ['required', Rule::in(['adjustment', 'damage'])],
            'lot_id' => ['required', 'integer', 'exists:lots,id'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'quantity' => ['required', 'numeric', 'decimal:0,4', 'between:-99999999,99999999', 'regex:/[1-9]/', ...($request->input('type') === 'damage' ? ['gt:0'] : [])],
            'adjusted_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        return new AdjustmentResource(Store::requestAdjustment($data)->load(self::DETAIL));
    }

    /** Approve or reject */
    public function status(Request $request, Adjustment $adjustment): AdjustmentResource
    {
        Gate::authorize('adjustments.approve');
        $status = (string) $request->validate(['status' => ['required', 'string']])['status'];
        Store::decideAdjustment($adjustment, $status);

        return new AdjustmentResource($adjustment->refresh()->load(self::DETAIL));
    }
}
