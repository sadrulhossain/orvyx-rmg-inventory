<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreSizeRequest;
use App\Http\Requests\Api\V1\UpdateSizeRequest;
use App\Http\Resources\Api\V1\SizeResource;
use App\Models\Size;
use App\Support\ListQuery;
use App\Support\Lists\SizeList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SizeController extends Controller
{
    /** List sizes */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Size::class);

        return SizeResource::collection(SizeList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All sizes as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', Size::class);
        $rows = Size::query()->orderBy('sort')->orderBy('id')->get();

        return response()->json(['data' => $rows->map(fn (Size $m) => ['id' => $m->id, 'label' => $m->name])->values()]);
    }

    /** Show a size */
    public function show(Size $size): SizeResource
    {
        Gate::authorize('view', $size);

        return new SizeResource($size);
    }

    /** Create a size */
    public function store(StoreSizeRequest $request): SizeResource
    {
        $size = Size::query()->create($request->validated());

        return new SizeResource($size->refresh());
    }

    /** Update a size */
    public function update(UpdateSizeRequest $request, Size $size): SizeResource
    {
        $size->update($request->validated());

        return new SizeResource($size->refresh());
    }

    /** Delete a size */
    public function destroy(Size $size): Response
    {
        Gate::authorize('delete', $size);
        $size->delete();

        return response()->noContent();
    }
}
