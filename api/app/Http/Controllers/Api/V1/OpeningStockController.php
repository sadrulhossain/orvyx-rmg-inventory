<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Certification;
use App\Models\Location;
use App\Models\Material;
use App\Models\Order;
use App\Models\StockEntry;
use App\Support\CsvImport;
use App\Support\CsvLookup;
use App\Support\Store;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OpeningStockController extends Controller
{
    /**
     * Load opening stock from CSV
     *
     * Columns `material` (code), `location` (code), `quantity`, `unit_price` (taka), `date`, `ownership`, `order`,
     * `shade_lot`, `certification`, `certificate_number`. Each line becomes one lot. A material that already has
     * stock history is refused, so a file cannot be loaded twice. All or nothing.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv', 'max:1024']])['file'];
        $material = new CsvLookup(Material::class, 'code');
        $location = new CsvLookup(Location::class, 'code');
        $order = new CsvLookup(Order::class, 'number');
        $certification = new CsvLookup(Certification::class, 'name');
        $used = array_flip(StockEntry::query()->distinct()->pluck('material_id')->all());
        $unused = function (string $attribute, mixed $value, Closure $fail) use ($material, $used): void {
            if (isset($used[$material->id((string) $value)])) {
                $fail("\"{$value}\" already has stock history. Use an adjustment.");
            }
        };

        $report = CsvImport::run($file, [
            'material' => ['required', $material->rule(), $unused],
            'location' => ['required', $location->rule()],
            'quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'lt:100000000'],
            'unit_price' => ['nullable', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'date' => ['required', 'date_format:Y-m-d'],
            'ownership' => ['nullable', Rule::in(array_keys((array) config('inventory.ownership')))],
            'order' => ['nullable', $order->rule()],
            'shade_lot' => ['nullable', 'string', 'max:40'],
            'certification' => ['nullable', $certification->rule()],
            'certificate_number' => ['nullable', 'string', 'max:80'],
        ], function (array $row) use ($material, $location, $order, $certification): void {
            [$taka, $paisa] = explode('.', ($row['unit_price'] ?? '0').'.');

            Store::openingStock([
                'material_id' => $material->id($row['material']),
                'order_id' => $order->id($row['order']),
                'ownership' => $row['ownership'] ?? 'own',
                'shade_lot' => $row['shade_lot'],
                'certification_id' => $certification->id($row['certification']),
                'certificate_number' => $row['certificate_number'],
                'unit_price' => (int) $taka * 100 + (int) str_pad($paisa, 2, '0'),
                'received_date' => $row['date'],
            ], (int) $location->id($row['location']), (string) $row['quantity']);
        });

        return response()->json(['data' => $report], $report['errors'] === [] ? 200 : 422);
    }
}
