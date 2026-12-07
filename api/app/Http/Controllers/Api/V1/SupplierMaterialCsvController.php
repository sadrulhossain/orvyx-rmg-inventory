<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreSupplierMaterialRequest;
use App\Models\Certification;
use App\Models\Material;
use App\Models\Supplier;
use App\Models\SupplierMaterial;
use App\Rules\CatalogueLine;
use App\Support\Csv;
use App\Support\CsvImport;
use App\Support\CsvLookup;
use App\Support\Lists\SupplierMaterialList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierMaterialCsvController extends Controller
{
    /** Export supplier materials as CSV (same search, sort and filters as the list) */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', SupplierMaterial::class);

        return Csv::download('supplier-materials.csv', ['supplier', 'material', 'quality', 'certification'], SupplierMaterialList::query($request)->lazy()->map(fn (SupplierMaterial $m) => [
            $m->supplier?->code,
            $m->material?->code,
            $m->quality,
            $m->certification?->name,
        ]));
    }

    /**
     * Import supplier materials from CSV
     *
     * Columns `supplier`, `material`, `quality`, `certification`. All or nothing: `errors` lists each bad line.
     */
    public function import(Request $request): JsonResponse
    {
        Gate::authorize('create', SupplierMaterial::class);
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv', 'max:1024']])['file'];
        $fields = StoreSupplierMaterialRequest::fields();
        $supplier = new CsvLookup(Supplier::class, 'code');
        $material = new CsvLookup(Material::class, 'code');
        $certification = new CsvLookup(Certification::class, 'name');

        $report = CsvImport::run($file, [
            'supplier' => ['required', $supplier->rule()],
            'material' => ['required', $material->rule()],
            'quality' => $fields['quality'],
            'certification' => ['nullable', $certification->rule()],
        ], function (array $row) use ($supplier, $material, $certification): void {
            if (CatalogueLine::exists((int) $supplier->id($row['supplier']), (int) $material->id($row['material']), $row['quality'], $certification->id($row['certification']))) {
                throw ValidationException::withMessages(['file' => "{$row['supplier']} already lists {$row['material']} with this quality and certification. Nothing was imported."]);
            }

            SupplierMaterial::query()->create([
                'quality' => $row['quality'],
                'supplier_id' => $supplier->id($row['supplier']),
                'material_id' => $material->id($row['material']),
                'certification_id' => $certification->id($row['certification']),
            ]);
        });

        return response()->json(['data' => $report], $report['errors'] === [] ? 200 : 422);
    }
}
