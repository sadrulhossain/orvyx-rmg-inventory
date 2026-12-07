<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LocationResource;
use App\Models\Location;
use App\Rules\UniqueInsensitive;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    /** List store locations */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Location::class);
        $query = ListQuery::apply(Location::query(), $request, search: ['code', 'name'], sortable: ['id', 'code', 'name', 'division'], filters: [
            'division' => fn (Builder $q, string $value) => $q->where('division', $value),
        ], default: 'code');

        return LocationResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All locations as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', Location::class);
        $rows = Location::query()->orderBy('code')->get();

        return response()->json(['data' => $rows->map(fn (Location $l) => ['id' => $l->id, 'label' => $l->code.' - '.$l->name.($l->active ? '' : ' (inactive)')])->values()]);
    }

    /** Show a location */
    public function show(Location $location): LocationResource
    {
        Gate::authorize('view', $location);

        return new LocationResource($location);
    }

    /** Create a location */
    public function store(Request $request): LocationResource
    {
        Gate::authorize('create', Location::class);

        return new LocationResource(Location::query()->create($request->validate($this->rules()))->refresh());
    }

    /** Update a location */
    public function update(Request $request, Location $location): LocationResource
    {
        Gate::authorize('update', $location);
        $location->update($request->validate(array_map(fn (array $r) => ['sometimes', ...$r], $this->rules($location->id))));

        return new LocationResource($location);
    }

    /** Delete a location that holds nothing and never did */
    public function destroy(Location $location): Response
    {
        Gate::authorize('delete', $location);
        $location->delete();

        return response()->noContent();
    }

    /** @return array<string, list<mixed>> */
    private function rules(?int $ignore = null): array
    {
        return [
            'code' => ['required', 'string', 'max:20', new UniqueInsensitive('locations', 'code', $ignore)],
            'name' => ['required', 'string', 'max:80'],
            'division' => ['required', Rule::in(array_keys((array) config('inventory.store_divisions')))],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
