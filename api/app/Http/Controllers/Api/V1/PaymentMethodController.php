<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PaymentMethodResource;
use App\Models\PaymentMethod;
use App\Rules\UniqueInsensitive;
use App\Support\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PaymentMethodController extends Controller
{
    /** List payment methods */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PaymentMethod::class);
        $query = ListQuery::apply(PaymentMethod::query(), $request, search: ['name'], sortable: ['id', 'name'], default: 'name');

        return PaymentMethodResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Payment methods in use, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', PaymentMethod::class);
        $rows = PaymentMethod::query()->where('active', true)->orderBy('name')->get();

        return response()->json(['data' => $rows->map(fn (PaymentMethod $m) => ['id' => $m->id, 'label' => $m->getAttribute('name')])->values()]);
    }

    /** Add a payment method */
    public function store(Request $request): PaymentMethodResource
    {
        Gate::authorize('create', PaymentMethod::class);
        $data = $request->validate(['name' => ['required', 'string', 'max:80', new UniqueInsensitive('payment_methods', 'name')], 'active' => ['sometimes', 'boolean']]);

        return new PaymentMethodResource(PaymentMethod::query()->create([...$data, 'key' => PaymentMethod::keyFor($data['name'])])->refresh());
    }

    /** Rename or switch off a payment method */
    public function update(Request $request, PaymentMethod $paymentMethod): PaymentMethodResource
    {
        Gate::authorize('update', $paymentMethod);
        $paymentMethod->update($request->validate(['name' => ['sometimes', 'required', 'string', 'max:80', new UniqueInsensitive('payment_methods', 'name', $paymentMethod->id)], 'active' => ['sometimes', 'boolean']]));

        return new PaymentMethodResource($paymentMethod);
    }

    /** Delete an unused payment method */
    public function destroy(PaymentMethod $paymentMethod): Response
    {
        Gate::authorize('delete', $paymentMethod);
        $paymentMethod->delete();

        return response()->noContent();
    }
}
