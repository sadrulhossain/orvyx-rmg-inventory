<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\InvoiceResource;
use App\Models\Invoice;
use App\Support\ListQuery;
use App\Support\Payments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    /** List supplier invoices */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Invoice::class);
        $query = ListQuery::apply(Payments::withPaid(Invoice::query())->with(['supplier', 'deliveries']), $request, search: ['number'], sortable: ['id', 'number', 'invoice_date', 'due_date', 'amount'], filters: [
            'supplier_id' => fn (Builder $q, string $value) => $q->where('supplier_id', (int) $value),
        ], default: '-id');

        return InvoiceResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show an invoice */
    public function show(Invoice $invoice): InvoiceResource
    {
        Gate::authorize('view', $invoice);

        return $this->resource($invoice);
    }

    /** Record an invoice. `amount` is integer paisa. */
    public function store(Request $request): InvoiceResource
    {
        Gate::authorize('create', Invoice::class);
        $data = $request->validate($this->rules());
        $this->assertNewNumber((int) $data['supplier_id'], $data['number']);

        return $this->resource(Invoice::query()->create($data));
    }

    /** Update an invoice */
    public function update(Request $request, Invoice $invoice): InvoiceResource
    {
        Gate::authorize('update', $invoice);
        $data = $request->validate(array_map(fn (array $r) => ['sometimes', ...$r], $this->rules()));

        if ($invoice->deliveries()->exists() && isset($data['supplier_id']) && (int) $data['supplier_id'] !== (int) $invoice->supplier_id) {
            throw ValidationException::withMessages(['supplier_id' => 'Goods were checked in on this invoice, so its supplier cannot change.']);
        }

        $this->assertNewNumber((int) ($data['supplier_id'] ?? $invoice->supplier_id), $data['number'] ?? $invoice->number, $invoice->id);
        $allocated = Payments::committed($invoice);

        if ($allocated !== 0 && isset($data['supplier_id']) && (int) $data['supplier_id'] !== (int) $invoice->supplier_id) {
            throw ValidationException::withMessages(['supplier_id' => 'Payments are allocated to this invoice, so its supplier cannot change.']);
        }

        if ($allocated !== 0 && isset($data['currency']) && $data['currency'] !== $invoice->currency) {
            throw ValidationException::withMessages(['currency' => 'Payments are allocated to this invoice, so its currency cannot change.']);
        }

        if (isset($data['amount']) && (int) $data['amount'] < $allocated) {
            throw ValidationException::withMessages(['amount' => 'This is less than what is already allocated to the invoice.']);
        }

        $invoice->update($data);

        return $this->resource($invoice);
    }

    /** Delete an invoice with no check-ins */
    public function destroy(Invoice $invoice): Response
    {
        Gate::authorize('delete', $invoice);
        $invoice->delete();

        return response()->noContent();
    }

    private function resource(Invoice $invoice): InvoiceResource
    {
        $fresh = Payments::withPaid(Invoice::query())->with(['supplier', 'deliveries'])->findOrFail($invoice->id);
        $fresh->wasRecentlyCreated = $invoice->wasRecentlyCreated; // keeps the 201

        return new InvoiceResource($fresh);
    }

    /** @return array<string, list<mixed>> */
    private function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'number' => ['required', 'string', 'max:60'],
            'invoice_date' => ['required', 'date_format:Y-m-d'],
            'amount' => ['required', 'integer', 'between:0,100000000000000'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'currency' => ['sometimes', 'string', Rule::in(config('inventory.currencies'))],
            'tax_amount' => ['sometimes', 'integer', 'between:0,100000000000000'],
        ];
    }

    private function assertNewNumber(int $supplier, string $number, ?int $ignore = null): void
    {
        $taken = Invoice::query()->where('supplier_id', $supplier)->whereRaw('lower(number) = ?', [mb_strtolower($number)])
            ->when($ignore, fn (Builder $q, int $id) => $q->whereKeyNot($id))->exists();

        if ($taken) {
            throw ValidationException::withMessages(['number' => 'This supplier already has an invoice with that number.']);
        }
    }
}
