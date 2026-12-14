<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreSupplierRequest;
use App\Http\Requests\Api\V1\UpdateSupplierRequest;
use App\Http\Resources\Api\V1\SupplierResource;
use App\Models\Supplier;
use App\Support\ListQuery;
use App\Support\Lists\SupplierList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SupplierController extends Controller
{
    /** List suppliers */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Supplier::class);

        return SupplierResource::collection(SupplierList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All suppliers as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', Supplier::class);
        $rows = Supplier::query()->orderBy('name')->orderBy('id')->get();

        return response()->json(['data' => $rows->map(fn (Supplier $m) => ['id' => $m->id, 'label' => $m->name.' ('.$m->code.')'])->values()]);
    }

    /** Show a supplier */
    public function show(Supplier $supplier): SupplierResource
    {
        Gate::authorize('view', $supplier);

        return new SupplierResource($supplier->load('contacts'));
    }

    /** Create a supplier */
    public function store(StoreSupplierRequest $request): SupplierResource
    {
        $data = $request->validated();
        $supplier = DB::transaction(function () use ($data) {
            $supplier = Supplier::query()->create(Arr::except($data, 'contacts'));
            $supplier->contacts()->createMany($data['contacts'] ?? []);

            return $supplier;
        });

        return new SupplierResource($supplier->refresh()->load('contacts'));
    }

    /** Update a supplier */
    public function update(UpdateSupplierRequest $request, Supplier $supplier): SupplierResource
    {
        $data = $request->validated();
        DB::transaction(function () use ($supplier, $data) {
            $supplier->update(Arr::except($data, 'contacts'));
            if (array_key_exists('contacts', $data)) {
                $supplier->contacts()->delete();
                $supplier->contacts()->createMany($data['contacts']);
            }
        });

        return new SupplierResource($supplier->refresh()->load('contacts'));
    }

    /** Delete a supplier */
    public function destroy(Supplier $supplier): Response
    {
        Gate::authorize('delete', $supplier);
        $supplier->delete();

        return response()->noContent();
    }
}
