<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUnitConversionRequest;
use App\Http\Requests\Api\V1\UpdateUnitConversionRequest;
use App\Http\Resources\Api\V1\UnitConversionResource;
use App\Models\UnitConversion;
use App\Support\ListQuery;
use App\Support\Lists\UnitConversionList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UnitConversionController extends Controller
{
    /** List unit conversions */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', UnitConversion::class);

        return UnitConversionResource::collection(UnitConversionList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All unit conversions as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', UnitConversion::class);
        $rows = UnitConversion::query()->with(['fromUnit', 'toUnit'])->orderBy('id')->orderBy('id')->get();

        return response()->json(['data' => $rows->map(fn (UnitConversion $m) => ['id' => $m->id, 'label' => $m->fromUnit?->code.' to '.$m->toUnit?->code])->values()]);
    }

    /** Show a unit conversion */
    public function show(UnitConversion $unitConversion): UnitConversionResource
    {
        Gate::authorize('view', $unitConversion);

        return new UnitConversionResource($unitConversion->load(['fromUnit', 'toUnit']));
    }

    /** Create a unit conversion */
    public function store(StoreUnitConversionRequest $request): UnitConversionResource
    {
        $unitConversion = UnitConversion::query()->create($request->validated());

        return new UnitConversionResource($unitConversion->refresh()->load(['fromUnit', 'toUnit']));
    }

    /** Update a unit conversion */
    public function update(UpdateUnitConversionRequest $request, UnitConversion $unitConversion): UnitConversionResource
    {
        $unitConversion->update($request->validated());

        return new UnitConversionResource($unitConversion->refresh()->load(['fromUnit', 'toUnit']));
    }

    /** Delete a unit conversion */
    public function destroy(UnitConversion $unitConversion): Response
    {
        Gate::authorize('delete', $unitConversion);
        $unitConversion->delete();

        return response()->noContent();
    }
}
