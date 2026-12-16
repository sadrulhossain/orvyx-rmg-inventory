<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Csv;
use App\Support\Payments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartyAccountController extends Controller
{
    /**
     * Ageing of what is owed to suppliers or by buyers
     *
     * @return array{data: list<array{party_id: int, party: string, currency: string, not_due: int, days_30: int, days_60: int, days_90: int, older: int, advance: int, net: int}>}
     */
    public function ageing(Request $request): array
    {
        $data = $request->validate(['direction' => ['required', $this->directions()]]);

        return ['data' => Payments::ageing($data['direction'])];
    }

    /**
     * Statement of one supplier or buyer in one currency
     *
     * @return array{data: array{party: string, currency: string, currencies: list<string>, opening: int, closing: int, lines: list<array{date: string, kind: string, reference: string, charge: int, paid: int, balance: int}>}}
     */
    public function statement(Request $request, string $direction, int $party): array
    {
        [$name, $statement] = $this->load($request, $direction, $party);

        return ['data' => ['party' => $name, ...$statement]];
    }

    /** Export a statement as CSV, amounts in minor units of its currency */
    public function export(Request $request, string $direction, int $party): StreamedResponse
    {
        [, $statement] = $this->load($request, $direction, $party);

        return Csv::download('statement.csv', ['date', 'kind', 'reference', 'charge_paisa', 'paid_paisa', 'balance_paisa', 'currency'], array_map(fn (array $line) => [...array_values($line), $statement['currency']], $statement['lines']));
    }

    /** @return array{0: string, 1: array{currency: string, currencies: list<string>, opening: int, closing: int, lines: list<array{date: string, kind: string, reference: string, charge: int, paid: int, balance: int}>}} */
    private function load(Request $request, string $direction, int $party): array
    {
        abort_unless(array_key_exists($direction, (array) config('inventory.payments.directions')), 404);
        $dates = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'], 'currency' => ['nullable', 'string', Rule::in((array) config('inventory.currencies'))]]);
        $name = DB::table(Payments::side($direction)['parties'])->where('id', $party)->value('name');
        abort_if($name === null, 404);

        return [(string) $name, Payments::statement($direction, $party, $dates['from'] ?? null, $dates['to'] ?? null, $dates['currency'] ?? null)];
    }

    private function directions(): mixed
    {
        return Rule::in(array_keys((array) config('inventory.payments.directions')));
    }
}
