<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PaymentResource;
use App\Models\Payment;
use App\Support\ListQuery;
use App\Support\Payments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    private const DETAIL = ['supplier', 'buyer', 'method', 'recorder', 'decider', 'reverses', 'reversal', 'allocations.invoice', 'allocations.buyerInvoice'];

    /** List payments and receipts */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Payment::class);
        $query = ListQuery::apply(Payment::query()->with(self::DETAIL), $request, search: ['number', 'transaction_number'], sortable: ['id', 'number', 'payment_date', 'amount'], filters: [
            'currency' => fn (Builder $q, string $value) => $q->where('currency', $value),
            'direction' => fn (Builder $q, string $value) => $q->where('direction', $value),
            'status' => fn (Builder $q, string $value) => $q->where('status', $value),
            'supplier_id' => fn (Builder $q, string $value) => $q->where('supplier_id', (int) $value),
            'buyer_id' => fn (Builder $q, string $value) => $q->where('buyer_id', (int) $value),
        ], default: '-id');

        return PaymentResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show a payment with its allocations */
    public function show(Payment $payment): PaymentResource
    {
        Gate::authorize('view', $payment);

        return new PaymentResource($payment->load(self::DETAIL));
    }

    /**
     * A party's invoices in one currency (BDT unless given) that can still take money
     *
     * @return array{data: list<array{id: int, number: string, invoice_date: string, due_date: string|null, amount: int, open: int}>}
     */
    public function openInvoices(Request $request): array
    {
        Gate::authorize('create', Payment::class);
        $data = $request->validate(['direction' => ['required', $this->directions()], 'party_id' => ['required', 'integer'], 'currency' => ['sometimes', 'string', $this->currencies()]]);

        return ['data' => Payments::openInvoices($data['direction'], (int) $data['party_id'], $data['currency'] ?? 'BDT')];
    }

    /**
     * Record a payment or receipt
     *
     * Amounts are integer minor units (paisa, cents) of `currency`, BDT unless given. A foreign payment needs
     * `exchange_rate`, the BDT for one unit, and pays only invoices in its currency. It counts only after
     * approval. What is not allocated is an advance.
     */
    public function store(Request $request): PaymentResource
    {
        Gate::authorize('create', Payment::class);
        // Buyer invoices are BDT only, so a receipt is too.
        $currencies = $request->input('direction') === 'buyer_receipt' ? Rule::in(['BDT']) : $this->currencies();
        $data = $request->validate([
            'direction' => ['required', $this->directions()],
            'currency' => ['sometimes', 'string', $currencies],
            'exchange_rate' => [Rule::requiredIf(fn () => $request->input('currency', 'BDT') !== 'BDT'), 'nullable', 'numeric', 'decimal:0,6', 'gt:0', 'max:100000'],
            'supplier_id' => ['required_if:direction,supplier_payment', 'nullable', 'integer', 'exists:suppliers,id'],
            'buyer_id' => ['required_if:direction,buyer_receipt', 'nullable', 'integer', 'exists:buyers,id'],
            'payment_method_id' => ['required', 'integer', Rule::exists('payment_methods', 'id')->where('active', true)],
            'payment_date' => ['required', 'date_format:Y-m-d'],
            'transaction_number' => ['nullable', 'string', 'max:80'],
            'amount' => ['required', 'integer', 'between:1,100000000000000'],
            'note' => ['nullable', 'string', 'max:500'],
            ...$this->allocationRules('sometimes'),
        ]);

        return new PaymentResource(Payments::record($data)->load(self::DETAIL));
    }

    /** Apply an advance to invoices */
    public function allocate(Request $request, Payment $payment): PaymentResource
    {
        Gate::authorize('create', Payment::class);
        $data = $request->validate($this->allocationRules('required'));
        Payments::allocate($payment, $data['allocations']);

        return new PaymentResource($payment->refresh()->load(self::DETAIL));
    }

    /** Approve or reject */
    public function status(Request $request, Payment $payment): PaymentResource
    {
        Gate::authorize('payments.approve');
        $status = (string) $request->validate(['status' => ['required', 'string']])['status'];
        Payments::decide($payment, $status);

        return new PaymentResource($payment->refresh()->load(self::DETAIL));
    }

    /** Reverse an approved payment; answers with the reversing entry */
    public function reverse(Request $request, Payment $payment): PaymentResource
    {
        Gate::authorize('payments.approve');
        $data = $request->validate(['payment_date' => ['required', 'date_format:Y-m-d'], 'reason' => ['required', 'string', 'max:500']]);

        return new PaymentResource(Payments::reverse($payment, $data['payment_date'], $data['reason'])->load(self::DETAIL));
    }

    private function directions(): mixed
    {
        return Rule::in(array_keys((array) config('inventory.payments.directions')));
    }

    private function currencies(): mixed
    {
        return Rule::in((array) config('inventory.currencies'));
    }

    /** @return array<string, list<mixed>> */
    private function allocationRules(string $presence): array
    {
        return [
            'allocations' => [$presence, 'array', 'max:200'],
            'allocations.*.invoice_id' => ['required', 'integer', 'distinct'],
            'allocations.*.amount' => ['required', 'integer', 'between:1,100000000000000'],
        ];
    }
}
