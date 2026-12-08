<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StoreReceiptResource;
use App\Models\StoreReceipt;
use App\Support\ListQuery;
use App\Support\Store;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreReceiptController extends Controller
{
    private const DETAIL = ['lot.material.unit', 'lot.order', 'location', 'receiver'];

    /** List receipts of finished goods and scrap */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', StoreReceipt::class);
        $query = ListQuery::apply(StoreReceipt::query()->with(self::DETAIL), $request, search: ['number', 'source'], sortable: ['id', 'number', 'received_date'], default: '-id');

        return StoreReceiptResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Receive finished goods or scrap from a section */
    public function store(Request $request): StoreReceiptResource
    {
        Gate::authorize('create', StoreReceipt::class);
        /** @var array{material_id: int, location_id: int, order_id?: int|null, quantity: string, received_date: string, source: string, note?: string|null} $data */
        $data = $request->validate([
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')->where('active', true)],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'lt:100000000'],
            'received_date' => ['required', 'date_format:Y-m-d'],
            'source' => ['required', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        return new StoreReceiptResource(Store::receive($data)->load(self::DETAIL));
    }
}
