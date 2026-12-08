<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Csv;
use App\Support\Reports;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /** report => its columns, also the CSV header. */
    private const COLUMNS = [
        'movement' => ['code', 'material', 'unit', 'opening', 'received', 'issued', 'closing'],
        'stock-age' => ['code', 'material', 'unit', 'days_30', 'days_90', 'days_180', 'older', 'total'],
        'valuation' => ['division', 'ownership', 'value'],
    ];

    /**
     * Stock movement, stock age or valuation
     *
     * `movement` takes `from` and `to` (the current month by default). `valuation` is in paisa and needs `stock.value`.
     *
     * @return array{data: list<array<string, string>>}
     */
    public function show(Request $request, string $report): array
    {
        return ['data' => $this->rows($request, $report)];
    }

    /** Export a report as CSV */
    public function export(Request $request, string $report): StreamedResponse
    {
        $rows = $this->rows($request, $report);
        $columns = array_map(fn (string $c) => $report === 'valuation' && $c === 'value' ? 'value_paisa' : $c, self::COLUMNS[$report]);

        return Csv::download("{$report}.csv", $columns, array_map(fn (array $row) => array_values($row), $rows));
    }

    /** @return list<array<string, string>> */
    private function rows(Request $request, string $report): array
    {
        abort_unless(array_key_exists($report, self::COLUMNS), 404);
        $today = now((string) config('inventory.timezone'));

        if ($report === 'valuation') {
            Gate::authorize('stock.value');

            return Reports::valuation();
        }

        if ($report === 'stock-age') {
            return Reports::stockAge($today->toDateString());
        }

        $dates = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']]);

        return Reports::movement($dates['from'] ?? $today->copy()->startOfMonth()->toDateString(), $dates['to'] ?? $today->toDateString());
    }
}
