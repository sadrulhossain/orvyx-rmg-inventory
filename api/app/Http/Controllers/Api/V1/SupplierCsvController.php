<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreSupplierRequest;
use App\Models\Supplier;
use App\Support\Csv;
use App\Support\CsvImport;
use App\Support\Lists\SupplierList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierCsvController extends Controller
{
    /** Export suppliers as CSV (same search, sort and filters as the list) */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Supplier::class);

        return Csv::download('suppliers.csv', ['code', 'name', 'country', 'contact_person', 'phone', 'email', 'address', 'active'], SupplierList::query($request)->lazy()->map(fn (Supplier $m) => [
            $m->code,
            $m->name,
            $m->country,
            $m->contact_person,
            $m->phone,
            $m->email,
            $m->address,
            $m->active ? 'yes' : 'no',
        ]));
    }

    /**
     * Import suppliers from CSV
     *
     * Columns `code`, `name`, `country`, `contact_person`, `phone`, `email`, `address`. All or nothing: `errors` lists each bad line.
     */
    public function import(Request $request): JsonResponse
    {
        Gate::authorize('create', Supplier::class);
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv', 'max:1024']])['file'];
        $fields = StoreSupplierRequest::fields();

        $report = CsvImport::run($file, [
            'code' => $fields['code'],
            'name' => $fields['name'],
            'country' => $fields['country'],
            'contact_person' => $fields['contact_person'],
            'phone' => $fields['phone'],
            'email' => $fields['email'],
            'address' => $fields['address'],
        ], fn (array $row) => Supplier::query()->create($row), unique: ['code']);

        return response()->json(['data' => $report], $report['errors'] === [] ? 200 : 422);
    }
}
