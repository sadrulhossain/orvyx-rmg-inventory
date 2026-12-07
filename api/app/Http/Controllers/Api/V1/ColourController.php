<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreColourRequest;
use App\Http\Requests\Api\V1\UpdateColourRequest;
use App\Http\Resources\Api\V1\ColourResource;
use App\Models\Colour;
use App\Support\ListQuery;
use App\Support\Lists\ColourList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ColourController extends Controller
{
    /** List colours */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Colour::class);

        return ColourResource::collection(ColourList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All colours as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', Colour::class);
        $rows = Colour::query()->orderBy('name')->orderBy('id')->get();

        return response()->json(['data' => $rows->map(fn (Colour $m) => ['id' => $m->id, 'label' => $m->name])->values()]);
    }

    /** Show a colour */
    public function show(Colour $colour): ColourResource
    {
        Gate::authorize('view', $colour);

        return new ColourResource($colour);
    }

    /** Create a colour */
    public function store(StoreColourRequest $request): ColourResource
    {
        $colour = Colour::query()->create($request->validated());

        return new ColourResource($colour->refresh());
    }

    /** Update a colour */
    public function update(UpdateColourRequest $request, Colour $colour): ColourResource
    {
        $colour->update($request->validated());

        return new ColourResource($colour->refresh());
    }

    /** Delete a colour */
    public function destroy(Colour $colour): Response
    {
        Gate::authorize('delete', $colour);
        $colour->delete();

        return response()->noContent();
    }
}
