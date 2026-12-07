<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMaterialCategoryRequest;
use App\Http\Requests\Api\V1\UpdateMaterialCategoryRequest;
use App\Http\Resources\Api\V1\MaterialCategoryResource;
use App\Models\MaterialCategory;
use App\Support\ListQuery;
use App\Support\Lists\MaterialCategoryList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class MaterialCategoryController extends Controller
{
    /** List material categories */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', MaterialCategory::class);

        return MaterialCategoryResource::collection(MaterialCategoryList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All material categories as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', MaterialCategory::class);
        $rows = MaterialCategory::query()->orderBy('name')->orderBy('id')->get();

        return response()->json(['data' => $rows->map(fn (MaterialCategory $m) => ['id' => $m->id, 'label' => $m->name])->values()]);
    }

    /** Show a material category */
    public function show(MaterialCategory $materialCategory): MaterialCategoryResource
    {
        Gate::authorize('view', $materialCategory);

        return new MaterialCategoryResource($materialCategory);
    }

    /** Create a material category */
    public function store(StoreMaterialCategoryRequest $request): MaterialCategoryResource
    {
        $materialCategory = MaterialCategory::query()->create($request->validated());

        return new MaterialCategoryResource($materialCategory->refresh());
    }

    /** Update a material category */
    public function update(UpdateMaterialCategoryRequest $request, MaterialCategory $materialCategory): MaterialCategoryResource
    {
        $materialCategory->update($request->validated());

        return new MaterialCategoryResource($materialCategory->refresh());
    }

    /** Delete a material category */
    public function destroy(MaterialCategory $materialCategory): Response
    {
        Gate::authorize('delete', $materialCategory);
        $materialCategory->delete();

        return response()->noContent();
    }
}
