<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMaterialRequest;
use App\Http\Requests\Api\V1\UpdateMaterialRequest;
use App\Http\Resources\Api\V1\MaterialResource;
use App\Models\Material;
use App\Support\ListQuery;
use App\Support\Lists\MaterialList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class MaterialController extends Controller
{
    /** List materials */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Material::class);

        return MaterialResource::collection(MaterialList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All materials as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', Material::class);
        $rows = Material::query()->with(['category', 'unit', 'colour', 'size'])->orderBy('code')->orderBy('id')->get();

        return response()->json(['data' => $rows->map(fn (Material $m) => ['id' => $m->id, 'label' => $m->code.' - '.$m->name.($m->active ? '' : ' (inactive)')])->values()]);
    }

    /** Show a material */
    public function show(Material $material): MaterialResource
    {
        Gate::authorize('view', $material);

        return new MaterialResource($material->load(['category', 'unit', 'colour', 'size']));
    }

    /** Create a material */
    public function store(StoreMaterialRequest $request): MaterialResource
    {
        $material = Material::query()->create($request->validated());

        return new MaterialResource($material->refresh()->load(['category', 'unit', 'colour', 'size']));
    }

    /** Update a material */
    public function update(UpdateMaterialRequest $request, Material $material): MaterialResource
    {
        $material->update($request->validated());

        return new MaterialResource($material->refresh()->load(['category', 'unit', 'colour', 'size']));
    }

    /** Delete a material */
    public function destroy(Material $material): Response
    {
        Gate::authorize('delete', $material);
        $material->delete();

        return response()->noContent();
    }
}
