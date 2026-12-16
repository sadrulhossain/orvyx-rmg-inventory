<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BuyerInvoiceResource;
use App\Models\BuyerInvoice;
use App\Rules\UniqueInsensitive;
use App\Support\ListQuery;
use App\Support\Payments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BuyerInvoiceController extends Controller
{
    /** List buyer invoices with what is paid */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', BuyerInvoice::class);
        $query = ListQuery::apply(Payments::withPaid(BuyerInvoice::query())->with(['buyer', 'order']), $request, search: ['number'], sortable: ['id', 'number', 'invoice_date', 'due_date', 'amount'], filters: [
            'buyer_id' => fn (Builder $q, string $value) => $q->where('buyer_id', (int) $value),
        ], default: '-id');

        return BuyerInvoiceResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a buyer invoice */
    public function show(BuyerInvoice $buyerInvoice): BuyerInvoiceResource
    {
        Gate::authorize('view', $buyerInvoice);

        return $this->resource($buyerInvoice);
    }

    /** Record a buyer invoice. `amount` is integer minor units of `currency`, BDT unless given. */
    public function store(Request $request): BuyerInvoiceResource
    {
        Gate::authorize('create', BuyerInvoice::class);

        return $this->resource(BuyerInvoice::query()->create($request->validate($this->rules())));
    }

    /** Update a buyer invoice */
    public function update(Request $request, BuyerInvoice $buyerInvoice): BuyerInvoiceResource
    {
        Gate::authorize('update', $buyerInvoice);
        $data = $request->validate(array_map(fn (array $r) => ['sometimes', ...$r], $this->rules($buyerInvoice->id)));
        $allocated = Payments::committed($buyerInvoice);

        if ($allocated !== 0 && isset($data['buyer_id']) && (int) $data['buyer_id'] !== (int) $buyerInvoice->getAttribute('buyer_id')) {
            throw ValidationException::withMessages(['buyer_id' => 'Payments are allocated to this invoice, so its buyer cannot change.']);
        }

        if ($allocated !== 0 && isset($data['currency']) && $data['currency'] !== $buyerInvoice->currency) {
            throw ValidationException::withMessages(['currency' => 'Payments are allocated to this invoice, so its currency cannot change.']);
        }

        if (isset($data['amount']) && (int) $data['amount'] < $allocated) {
            throw ValidationException::withMessages(['amount' => 'This is less than what is already allocated to the invoice.']);
        }

        $buyerInvoice->update($data);

        return $this->resource($buyerInvoice);
    }

    /** Delete a buyer invoice with no payments */
    public function destroy(BuyerInvoice $buyerInvoice): Response
    {
        Gate::authorize('delete', $buyerInvoice);
        $buyerInvoice->delete();

        return response()->noContent();
    }

    private function resource(BuyerInvoice $invoice): BuyerInvoiceResource
    {
        $fresh = Payments::withPaid(BuyerInvoice::query())->with(['buyer', 'order'])->findOrFail($invoice->id);
        $fresh->wasRecentlyCreated = $invoice->wasRecentlyCreated; // keeps the 201

        return new BuyerInvoiceResource($fresh);
    }

    /** @return array<string, list<mixed>> */
    private function rules(?int $ignore = null): array
    {
        return [
            'buyer_id' => ['required', 'integer', 'exists:buyers,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'number' => ['required', 'string', 'max:60', new UniqueInsensitive('buyer_invoices', 'number', $ignore)],
            'invoice_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'amount' => ['required', 'integer', 'between:1,100000000000000'],
            'currency' => ['sometimes', 'string', Rule::in(config('inventory.currencies'))],
        ];
    }
}
