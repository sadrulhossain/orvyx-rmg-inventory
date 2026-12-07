<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreBuyerRequest;
use App\Models\Buyer;
use App\Support\Csv;
use App\Support\CsvImport;
use App\Support\Lists\BuyerList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BuyerCsvController extends Controller
{
    /** Export buyers as CSV (same search, sort and filters as the list) */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Buyer::class);

        return Csv::download('buyers.csv', ['code', 'name', 'country', 'contact_person', 'phone', 'email', 'address', 'active'], BuyerList::query($request)->lazy()->map(fn (Buyer $m) => [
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
     * Import buyers from CSV
     *
     * Columns `code`, `name`, `country`, `contact_person`, `phone`, `email`, `address`. All or nothing: `errors` lists each bad line.
     */
    public function import(Request $request): JsonResponse
    {
        Gate::authorize('create', Buyer::class);
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv', 'max:1024']])['file'];
        $fields = StoreBuyerRequest::fields();

        $report = CsvImport::run($file, [
            'code' => $fields['code'],
            'name' => $fields['name'],
            'country' => $fields['country'],
            'contact_person' => $fields['contact_person'],
            'phone' => $fields['phone'],
            'email' => $fields['email'],
            'address' => $fields['address'],
        ], fn (array $row) => Buyer::query()->create($row), unique: ['code']);

        return response()->json(['data' => $report], $report['errors'] === [] ? 200 : 422);
    }
}
