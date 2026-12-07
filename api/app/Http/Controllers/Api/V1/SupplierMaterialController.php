<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreSupplierMaterialRequest;
use App\Http\Requests\Api\V1\UpdateSupplierMaterialRequest;
use App\Http\Resources\Api\V1\SupplierMaterialResource;
use App\Models\SupplierMaterial;
use App\Support\ListQuery;
use App\Support\Lists\SupplierMaterialList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SupplierMaterialController extends Controller
{
    /** List supplier materials */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', SupplierMaterial::class);

        return SupplierMaterialResource::collection(SupplierMaterialList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All supplier materials as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', SupplierMaterial::class);
        $rows = SupplierMaterial::query()->with(['supplier', 'material', 'certification'])->orderBy('id')->orderBy('id')->get();

        return response()->json(['data' => $rows->map(fn (SupplierMaterial $m) => ['id' => $m->id, 'label' => $m->supplier?->name.' - '.$m->material?->name])->values()]);
    }

    /** Show a supplier material */
    public function show(SupplierMaterial $supplierMaterial): SupplierMaterialResource
    {
        Gate::authorize('view', $supplierMaterial);

        return new SupplierMaterialResource($supplierMaterial->load(['supplier', 'material', 'certification']));
    }

    /** Create a supplier material */
    public function store(StoreSupplierMaterialRequest $request): SupplierMaterialResource
    {
        $supplierMaterial = SupplierMaterial::query()->create($request->validated());

        return new SupplierMaterialResource($supplierMaterial->refresh()->load(['supplier', 'material', 'certification']));
    }

    /** Update a supplier material */
    public function update(UpdateSupplierMaterialRequest $request, SupplierMaterial $supplierMaterial): SupplierMaterialResource
    {
        $supplierMaterial->update($request->validated());

        return new SupplierMaterialResource($supplierMaterial->refresh()->load(['supplier', 'material', 'certification']));
    }

    /** Delete a supplier material */
    public function destroy(SupplierMaterial $supplierMaterial): Response
    {
        Gate::authorize('delete', $supplierMaterial);
        $supplierMaterial->delete();

        return response()->noContent();
    }
}
