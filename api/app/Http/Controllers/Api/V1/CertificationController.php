<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCertificationRequest;
use App\Http\Requests\Api\V1\UpdateCertificationRequest;
use App\Http\Resources\Api\V1\CertificationResource;
use App\Models\Certification;
use App\Support\ListQuery;
use App\Support\Lists\CertificationList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CertificationController extends Controller
{
    /** List certifications */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Certification::class);

        return CertificationResource::collection(CertificationList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All certifications as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', Certification::class);
        $rows = Certification::query()->orderBy('name')->orderBy('id')->get();

        return response()->json(['data' => $rows->map(fn (Certification $m) => ['id' => $m->id, 'label' => $m->name.($m->active ? '' : ' (inactive)')])->values()]);
    }

    /** Show a certification */
    public function show(Certification $certification): CertificationResource
    {
        Gate::authorize('view', $certification);

        return new CertificationResource($certification);
    }

    /** Create a certification */
    public function store(StoreCertificationRequest $request): CertificationResource
    {
        $certification = Certification::query()->create([...$request->validated(), 'key' => Certification::keyFor($request->string('name')->toString())]);

        return new CertificationResource($certification->refresh());
    }

    /** Update a certification */
    public function update(UpdateCertificationRequest $request, Certification $certification): CertificationResource
    {
        $certification->update($request->validated());

        return new CertificationResource($certification->refresh());
    }

    /** Delete a certification */
    public function destroy(Certification $certification): Response
    {
        Gate::authorize('delete', $certification);
        $certification->delete();

        return response()->noContent();
    }
}
