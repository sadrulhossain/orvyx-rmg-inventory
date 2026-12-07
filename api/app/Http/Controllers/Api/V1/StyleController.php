<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreStyleRequest;
use App\Http\Requests\Api\V1\SyncStyleBomRequest;
use App\Http\Requests\Api\V1\UpdateStyleRequest;
use App\Http\Resources\Api\V1\StyleResource;
use App\Models\Style;
use App\Support\Bom;
use App\Support\ListQuery;
use App\Support\Lists\StyleList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class StyleController extends Controller
{
    private const DETAIL = ['buyer', 'bomLines.material.unit', 'bomLines.colour', 'bomLines.size'];

    /** List styles */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Style::class);

        return StyleResource::collection(StyleList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All styles as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', Style::class);
        $rows = Style::query()->orderBy('code')->get();

        return response()->json(['data' => $rows->map(fn (Style $s) => ['id' => $s->id, 'label' => $s->code.' - '.$s->name.($s->active ? '' : ' (inactive)')])->values()]);
    }

    /** Show a style with its bill of materials */
    public function show(Style $style): StyleResource
    {
        Gate::authorize('view', $style);

        return new StyleResource($style->load(self::DETAIL));
    }

    /** Create a style */
    public function store(StoreStyleRequest $request): StyleResource
    {
        return new StyleResource(Style::query()->create($request->validated())->refresh()->load('buyer'));
    }

    /** Update a style */
    public function update(UpdateStyleRequest $request, Style $style): StyleResource
    {
        $style->update($request->validated());

        return new StyleResource($style->refresh()->load('buyer'));
    }

    /**
     * Save a style's bill of materials
     *
     * Send every line: lines left out are removed. Orders already created keep their own copy.
     */
    public function bom(SyncStyleBomRequest $request, Style $style): StyleResource
    {
        /** @var list<array<string, mixed>> $lines */
        $lines = array_values((array) $request->validated('lines'));
        Bom::sync($style->bomLines(), $lines);

        return new StyleResource($style->load(self::DETAIL));
    }

    /** Delete a style */
    public function destroy(Style $style): Response
    {
        Gate::authorize('delete', $style);
        $style->delete();

        return response()->noContent();
    }
}
