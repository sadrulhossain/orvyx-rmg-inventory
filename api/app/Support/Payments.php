<?php

namespace App\Support;

use App\Models\BuyerInvoice;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

/**
 * The payments register. Only approved payments count. Nothing approved is edited or deleted: a mistake is
 * reversed by an opposite payment. What a payment does not allocate to invoices is an advance.
 * Invoice paid amounts and statuses are always calculated from the allocations.
 * A payment is in one currency and pays only invoices in that currency, so amounts of different currencies are
 * never added together. Buyer invoices are always BDT.
 */
final class Payments
{
    /** direction => where its party and invoices are. */
    private const SIDES = [
        'supplier_payment' => ['party' => 'supplier_id', 'parties' => 'suppliers', 'invoices' => 'invoices', 'key' => 'invoice_id', 'currency' => 'i.currency', 'model' => Invoice::class, 'page' => '/invoices'],
        'buyer_receipt' => ['party' => 'buyer_id', 'parties' => 'buyers', 'invoices' => 'buyer_invoices', 'key' => 'buyer_invoice_id', 'currency' => "'BDT'", 'model' => BuyerInvoice::class, 'page' => '/buyer-invoices'],
    ];

    /** @return array{party: string, parties: string, invoices: string, key: string, currency: string, model: class-string<Invoice>|class-string<BuyerInvoice>, page: string} */
    public static function side(string $direction): array
    {
        return self::SIDES[$direction];
    }

    /**
     * Adds `paid` (from approved payments) to an invoice query.
     *
     * @template TModel of Invoice|BuyerInvoice
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function withPaid(Builder $query): Builder
    {
        $table = $query->getModel()->getTable();
        $key = $query->getModel() instanceof BuyerInvoice ? 'buyer_invoice_id' : 'invoice_id';

        return $query->select("{$table}.*")->selectRaw(
            "coalesce((select sum(a.amount) from payment_allocations a join payments p on p.id = a.payment_id where a.{$key} = {$table}.id and p.status = 'approved'), 0)::bigint as paid",
        );
    }

    /** @return string one of inventory.payments.invoice_statuses */
    public static function status(int $amount, int $paid): string
    {
        return $paid <= 0 ? 'unpaid' : ($paid >= $amount ? 'paid' : 'partly_paid');
    }

    /** What is already allocated to an invoice, counting payments still waiting for approval. */
    public static function committed(Invoice|BuyerInvoice $invoice): int
    {
        $key = $invoice instanceof BuyerInvoice ? 'buyer_invoice_id' : 'invoice_id';

        return (int) DB::table('payment_allocations as a')->join('payments as p', 'p.id', '=', 'a.payment_id')
            ->where("a.{$key}", $invoice->id)->whereIn('p.status', ['submitted', 'approved'])->sum('a.amount');
    }

    /**
     * A party's invoices in one currency that can still take money.
     *
     * @return list<array{id: int, number: string, invoice_date: string, due_date: string|null, amount: int, open: int}>
     */
    public static function openInvoices(string $direction, int $partyId, string $currency = 'BDT'): array
    {
        $side = self::side($direction);
        $rows = DB::select(<<<SQL
            select i.id, i.number, i.invoice_date, i.due_date, i.amount,
                   i.amount - coalesce((select sum(a.amount) from payment_allocations a join payments p on p.id = a.payment_id
                                        where a.{$side['key']} = i.id and p.status in ('submitted', 'approved')), 0) as open
            from {$side['invoices']} i
            where i.{$side['party']} = ? and {$side['currency']} = ?
            order by coalesce(i.due_date, i.invoice_date), i.id
            SQL, [$partyId, $currency]);

        return array_values(array_map(fn (object $r) => [
            'id' => (int) $r->id,
            'number' => (string) $r->number,
            'invoice_date' => (string) $r->invoice_date,
            'due_date' => $r->due_date === null ? null : (string) $r->due_date,
            'amount' => (int) $r->amount,
            'open' => (int) $r->open,
        ], array_filter($rows, fn (object $r) => (int) $r->open > 0)));
    }

    /**
     * @param  array<string, mixed>  $data  validated payment, with optional `allocations`
     */
    public static function record(array $data): Payment
    {
        return DB::transaction(function () use ($data): Payment {
            $side = self::side($data['direction']);
            $method = PaymentMethod::query()->lockForUpdate()->findOrFail($data['payment_method_id']);
            self::assertTransaction($method, $data['transaction_number'] ?? null);

            $payment = new Payment([
                'number' => Documents::number('PAY', 'payment_numbers'),
                'direction' => $data['direction'],
                $side['party'] => $data[$side['party']],
                'payment_method_id' => $method->id,
                'payment_date' => $data['payment_date'],
                'transaction_number' => $data['transaction_number'] ?? null,
                'amount' => $data['amount'],
                'currency' => $data['currency'] ?? 'BDT',
                'exchange_rate' => ($data['currency'] ?? 'BDT') === 'BDT' ? 1 : $data['exchange_rate'],
                'note' => $data['note'] ?? null,
                'recorded_by' => Auth::id(),
            ]);
            $payment->forceFill(['status' => 'submitted'])->save();

            self::addAllocations($payment, $data['allocations'] ?? []);
            Documents::askApproval('payments', 'payment.submitted', (string) $payment->getAttribute('number'), "/payments/{$payment->id}");

            return $payment;
        });
    }

    /**
     * Applies part of an advance to invoices.
     *
     * @param  array<int, array{invoice_id: int, amount: int}>  $allocations
     */
    public static function allocate(Payment $payment, array $allocations): void
    {
        DB::transaction(function () use ($payment, $allocations): void {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->getAttribute('status') === 'rejected' || $payment->getAttribute('reverses_id') !== null || $payment->reversal()->exists()) {
                throw ValidationException::withMessages(['allocations' => 'This payment cannot be allocated.']);
            }

            self::addAllocations($payment, $allocations);
        });
    }

    public static function decide(Payment $payment, string $to): void
    {
        DB::transaction(function () use ($payment, $to): void {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            Documents::move($locked, 'payment', 'payments', $to, ['approved', 'rejected']);
        });
    }

    /** An opposite payment, already approved, that takes the money and its allocations back. */
    public static function reverse(Payment $payment, string $date, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $date, $reason): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->getAttribute('status') !== 'approved' || $payment->getAttribute('reverses_id') !== null || $payment->reversal()->exists()) {
                throw ValidationException::withMessages(['status' => 'Only an approved payment that was not reversed can be reversed.']);
            }

            $reversal = new Payment([
                ...$payment->only(['direction', 'supplier_id', 'buyer_id', 'payment_method_id', 'currency', 'exchange_rate']),
                'number' => Documents::number('PAY', 'payment_numbers'),
                'payment_date' => $date,
                'amount' => -$payment->amount,
                'note' => $reason,
                'reverses_id' => $payment->id,
                'recorded_by' => Auth::id(),
            ]);
            $reversal->forceFill(['status' => 'approved', 'decided_by' => Auth::id(), 'decided_at' => now()])->save();

            foreach ($payment->allocations()->get() as $allocation) {
                $reversal->allocations()->create([
                    'invoice_id' => $allocation->getAttribute('invoice_id'),
                    'buyer_invoice_id' => $allocation->getAttribute('buyer_invoice_id'),
                    'amount' => -(int) $allocation->getAttribute('amount'),
                ]);
            }

            return $reversal;
        });
    }

    /**
     * Invoices and approved payments of one party in one currency, in date order. A positive balance is still to
     * be paid, a negative one is an advance. Without a currency it is BDT, or the first one the party has if it
     * has nothing in BDT.
     *
     * @return array{currency: string, currencies: list<string>, opening: int, closing: int, lines: list<array{date: string, kind: string, reference: string, charge: int, paid: int, balance: int}>}
     */
    public static function statement(string $direction, int $partyId, ?string $from, ?string $to, ?string $currency = null): array
    {
        $side = self::side($direction);
        $currencies = array_map(fn (object $r) => (string) $r->currency, DB::select(<<<SQL
            select {$side['currency']} as currency from {$side['invoices']} i where i.{$side['party']} = ?
            union
            select p.currency from payments p where p.{$side['party']} = ? and p.status = 'approved'
            order by currency
            SQL, [$partyId, $partyId]));
        $currency ??= $currencies === [] || in_array('BDT', $currencies, true) ? 'BDT' : $currencies[0];
        $rows = DB::select(<<<SQL
            select * from (
                select i.invoice_date as date, 'invoice' as kind, i.number as reference, i.amount as charge, 0 as paid, i.id
                from {$side['invoices']} i where i.{$side['party']} = ? and {$side['currency']} = ?
                union all
                select p.payment_date, case when p.reverses_id is null then 'payment' else 'reversal' end, p.number, 0, p.amount, p.id
                from payments p where p.{$side['party']} = ? and p.status = 'approved' and p.currency = ?
            ) s order by date, kind, id
            SQL, [$partyId, $currency, $partyId, $currency]);

        $balance = $opening = 0;
        $lines = [];

        foreach ($rows as $row) {
            if ($to !== null && $row->date > $to) {
                break;
            }

            $balance += (int) $row->charge - (int) $row->paid;

            if ($from !== null && $row->date < $from) {
                $opening = $balance;

                continue;
            }

            $lines[] = ['date' => (string) $row->date, 'kind' => (string) $row->kind, 'reference' => (string) $row->reference, 'charge' => (int) $row->charge, 'paid' => (int) $row->paid, 'balance' => $balance];
        }

        return ['currency' => $currency, 'currencies' => $currencies, 'opening' => $opening, 'closing' => $balance, 'lines' => $lines];
    }

    /**
     * Per party and currency: unpaid invoice amounts by days past due (the invoice date when there is no due date),
     * the unallocated advance, and the net.
     *
     * @return list<array{party_id: int, party: string, currency: string, not_due: int, days_30: int, days_60: int, days_90: int, older: int, advance: int, net: int}>
     */
    public static function ageing(string $direction): array
    {
        $side = self::side($direction);
        $today = self::today();
        $rows = DB::select(<<<SQL
            with due as (
                select i.{$side['party']} as party_id, {$side['currency']} as currency, ?::date - coalesce(i.due_date, i.invoice_date) as days,
                       i.amount - coalesce((select sum(a.amount) from payment_allocations a join payments p on p.id = a.payment_id
                                            where a.{$side['key']} = i.id and p.status = 'approved'), 0) as open
                from {$side['invoices']} i
            ), buckets as (
                select party_id, currency,
                       coalesce(sum(open) filter (where days <= 0), 0) as not_due,
                       coalesce(sum(open) filter (where days between 1 and 30), 0) as days_30,
                       coalesce(sum(open) filter (where days between 31 and 60), 0) as days_60,
                       coalesce(sum(open) filter (where days between 61 and 90), 0) as days_90,
                       coalesce(sum(open) filter (where days > 90), 0) as older
                from due where open > 0 group by party_id, currency
            ), advances as (
                select p.{$side['party']} as party_id, p.currency,
                       sum(p.amount - coalesce((select sum(a.amount) from payment_allocations a where a.payment_id = p.id), 0)) as advance
                from payments p where p.{$side['party']} is not null and p.status = 'approved'
                group by p.{$side['party']}, p.currency
            ), k as (
                select party_id, currency from buckets
                union
                select party_id, currency from advances where advance <> 0
            )
            select x.id as party_id, x.name as party, k.currency,
                   coalesce(b.not_due, 0) as not_due, coalesce(b.days_30, 0) as days_30, coalesce(b.days_60, 0) as days_60,
                   coalesce(b.days_90, 0) as days_90, coalesce(b.older, 0) as older, coalesce(v.advance, 0) as advance
            from k
            join {$side['parties']} x on x.id = k.party_id
            left join buckets b on b.party_id = k.party_id and b.currency = k.currency
            left join advances v on v.party_id = k.party_id and v.currency = k.currency
            order by x.name, x.id, k.currency
            SQL, [$today]);

        return array_values(array_map(function (object $r): array {
            $row = ['party_id' => (int) $r->party_id, 'party' => (string) $r->party, 'currency' => (string) $r->currency, 'not_due' => (int) $r->not_due, 'days_30' => (int) $r->days_30, 'days_60' => (int) $r->days_60, 'days_90' => (int) $r->days_90, 'older' => (int) $r->older, 'advance' => (int) $r->advance];
            $row['net'] = $row['not_due'] + $row['days_30'] + $row['days_60'] + $row['days_90'] + $row['older'] - $row['advance'];

            return $row;
        }, $rows));
    }

    /** Tells those who watch payments about each invoice once, when it first becomes overdue. Returns how many. */
    public static function notifyOverdue(): int
    {
        // A permission nobody has been given yet has no row; there is nobody to tell.
        if (Permission::query()->where('name', 'payments.alerts')->doesntExist()) {
            return 0;
        }

        $users = User::permission('payments.alerts')->whereNull('suspended_at')->get();
        $count = 0;

        if ($users->isEmpty()) {
            return 0;
        }

        foreach (self::SIDES as $side) {
            /** @var Builder<Invoice|BuyerInvoice> $query */
            $query = $side['model']::query();
            $overdue = self::withPaid($query)->whereNull('overdue_notified_at')->whereNotNull('due_date')->where('due_date', '<', self::today())->get();

            foreach ($overdue as $invoice) {
                if ((int) $invoice->getAttribute('paid') >= (int) $invoice->getAttribute('amount')) {
                    continue;
                }

                Notify::send($users, 'invoice.overdue', ['number' => (string) $invoice->getAttribute('number'), 'date' => (string) $invoice->due_date?->toDateString()], $side['page']);
                self::markNotified($invoice);
                $count++;
            }
        }

        return $count;
    }

    /** Today where the factory is. */
    private static function today(): string
    {
        return now((string) config('inventory.timezone'))->toDateString();
    }

    private static function markNotified(Model $invoice): void
    {
        // Not through the model: this is bookkeeping, not a change to audit.
        DB::table($invoice->getTable())->where('id', $invoice->getKey())->update(['overdue_notified_at' => now()]);
    }

    /** Everything but cash has a transaction number, and it is entered once. Reversed or rejected ones free it. */
    private static function assertTransaction(PaymentMethod $method, ?string $number): void
    {
        if ($number === null || $number === '') {
            if ($method->getAttribute('key') !== 'cash') {
                throw ValidationException::withMessages(['transaction_number' => 'Enter the transaction, cheque or reference number.']);
            }

            return;
        }

        $taken = Payment::query()->where('payment_method_id', $method->id)->whereRaw('lower(transaction_number) = ?', [mb_strtolower($number)])
            ->where('status', '!=', 'rejected')->whereDoesntHave('reversal')->exists();

        if ($taken) {
            throw ValidationException::withMessages(['transaction_number' => 'A payment with this number is already recorded.']);
        }
    }

    /** @param  array<int, array{invoice_id: int, amount: int}>  $allocations  `invoice_id` is of the payment's side */
    private static function addAllocations(Payment $payment, array $allocations): void
    {
        $side = self::side((string) $payment->getAttribute('direction'));
        $used = (int) $payment->allocations()->sum('amount');

        // Locked in invoice order, so two payments of the same invoices cannot deadlock.
        usort($allocations, fn (array $a, array $b) => $a['invoice_id'] <=> $b['invoice_id']);

        foreach ($allocations as $allocation) {
            $invoice = $side['model']::query()->lockForUpdate()->find($allocation['invoice_id']);

            if ($invoice === null || (int) $invoice->getAttribute($side['party']) !== (int) $payment->getAttribute($side['party'])) {
                throw ValidationException::withMessages(['allocations' => 'An invoice does not belong to this party.']);
            }

            $currency = $invoice instanceof Invoice ? $invoice->currency : 'BDT';

            if ($currency !== $payment->currency) {
                throw ValidationException::withMessages(['allocations' => "Invoice {$invoice->getAttribute('number')} is in {$currency}, the payment is in {$payment->currency}."]);
            }

            $open = (int) $invoice->getAttribute('amount') - self::committed($invoice);

            if ((int) $allocation['amount'] > $open) {
                throw ValidationException::withMessages(['allocations' => "More than invoice {$invoice->getAttribute('number')} still needs."]);
            }

            $used += (int) $allocation['amount'];
            $payment->allocations()->create([$side['key'] => $invoice->id, 'amount' => $allocation['amount']]);
        }

        if ($used > $payment->amount) {
            throw ValidationException::withMessages(['allocations' => 'More is allocated than was paid.']);
        }
    }
}
