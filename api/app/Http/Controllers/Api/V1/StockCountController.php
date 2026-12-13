<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StockCountResource;
use App\Models\StockCount;
use App\Support\ListQuery;
use App\Support\StockCounts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Routes are gated with `can:stock_counts.*` in routes/api.php. */
class StockCountController extends Controller
{
    private const DETAIL = ['location', 'creator', 'decider'];

    private const LINES = ['lines.material.unit', 'lines.lot', 'lines.location'];

    /** List stock counts */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = ListQuery::apply(StockCount::query()->with(self::DETAIL), $request, search: ['number'], sortable: ['id', 'number', 'count_date'], filters: [
            'status' => fn (Builder $q, string $value) => $q->where('status', $value),
        ], default: '-id');

        return StockCountResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** One count with its sheet lines (blind until submitted) */
    public function show(StockCount $stockCount): StockCountResource
    {
        return new StockCountResource($stockCount->load([...self::DETAIL, ...self::LINES]));
    }

    /**
     * Make a count sheet
     *
     * Lists every lot and location that holds stock in the chosen division and/or location, as the ledger stands now.
     */
    public function store(Request $request): StockCountResource
    {
        $data = $request->validate([
            'division' => ['nullable', 'string', Rule::in(array_keys((array) config('inventory.store_divisions')))],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'count_date' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        return new StockCountResource(StockCounts::create($data)->load([...self::DETAIL, ...self::LINES]));
    }

    /** Enter counted quantities (write 0 where nothing was found) */
    public function lines(Request $request, StockCount $stockCount): StockCountResource
    {
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.id' => ['required', 'integer'],
            'lines.*.counted_quantity' => ['required', 'numeric', 'decimal:0,4', 'between:0,99999999'],
        ]);
        StockCounts::enter($stockCount, $data['lines']);

        return new StockCountResource($stockCount->refresh()->load([...self::DETAIL, ...self::LINES]));
    }

    /**
     * Submit, cancel, approve or reject
     *
     * Approving posts each variance to the stock ledger as an adjustment; `reasons` (line id to text) is required for every line with a variance.
     */
    public function status(Request $request, StockCount $stockCount): StockCountResource
    {
        $data = $request->validate([
            'status' => ['required', 'string'],
            'reasons' => ['nullable', 'array'],
            'reasons.*' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['status'] === 'approved') {
            Gate::authorize('stock_counts.approve');
            StockCounts::approve($stockCount, $data['reasons'] ?? []);
        } else {
            if (in_array($data['status'], ['submitted', 'cancelled'], true)) {
                Gate::authorize('stock_counts.create');
            }

            StockCounts::move($stockCount, $data['status']);
        }

        return new StockCountResource($stockCount->refresh()->load([...self::DETAIL, ...self::LINES]));
    }
}
