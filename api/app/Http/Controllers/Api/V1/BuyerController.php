<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreBuyerRequest;
use App\Http\Requests\Api\V1\UpdateBuyerRequest;
use App\Http\Resources\Api\V1\BuyerResource;
use App\Models\Buyer;
use App\Support\ListQuery;
use App\Support\Lists\BuyerList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BuyerController extends Controller
{
    /** List buyers */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Buyer::class);

        return BuyerResource::collection(BuyerList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All buyers as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', Buyer::class);
        $rows = Buyer::query()->orderBy('name')->orderBy('id')->get();

        return response()->json(['data' => $rows->map(fn (Buyer $m) => ['id' => $m->id, 'label' => $m->name.' ('.$m->code.')'])->values()]);
    }

    /** Show a buyer */
    public function show(Buyer $buyer): BuyerResource
    {
        Gate::authorize('view', $buyer);

        return new BuyerResource($buyer);
    }

    /** Create a buyer */
    public function store(StoreBuyerRequest $request): BuyerResource
    {
        $buyer = Buyer::query()->create($request->validated());

        return new BuyerResource($buyer->refresh());
    }

    /** Update a buyer */
    public function update(UpdateBuyerRequest $request, Buyer $buyer): BuyerResource
    {
        $buyer->update($request->validated());

        return new BuyerResource($buyer->refresh());
    }

    /** Delete a buyer */
    public function destroy(Buyer $buyer): Response
    {
        Gate::authorize('delete', $buyer);
        $buyer->delete();

        return response()->noContent();
    }
}
