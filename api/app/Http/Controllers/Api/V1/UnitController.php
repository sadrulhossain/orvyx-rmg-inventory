<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUnitRequest;
use App\Http\Requests\Api\V1\UpdateUnitRequest;
use App\Http\Resources\Api\V1\UnitResource;
use App\Models\Unit;
use App\Support\ListQuery;
use App\Support\Lists\UnitList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UnitController extends Controller
{
    /** List units */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Unit::class);

        return UnitResource::collection(UnitList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All units as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', Unit::class);
        $rows = Unit::query()->orderBy('code')->orderBy('id')->get();

        return response()->json(['data' => $rows->map(fn (Unit $m) => ['id' => $m->id, 'label' => $m->code])->values()]);
    }

    /** Show a unit */
    public function show(Unit $unit): UnitResource
    {
        Gate::authorize('view', $unit);

        return new UnitResource($unit);
    }

    /** Create a unit */
    public function store(StoreUnitRequest $request): UnitResource
    {
        $unit = Unit::query()->create($request->validated());

        return new UnitResource($unit->refresh());
    }

    /** Update a unit */
    public function update(UpdateUnitRequest $request, Unit $unit): UnitResource
    {
        $unit->update($request->validated());

        return new UnitResource($unit->refresh());
    }

    /** Delete a unit */
    public function destroy(Unit $unit): Response
    {
        Gate::authorize('delete', $unit);
        $unit->delete();

        return response()->noContent();
    }
}
