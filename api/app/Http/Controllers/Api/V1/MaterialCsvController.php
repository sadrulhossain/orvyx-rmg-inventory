<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMaterialRequest;
use App\Models\Colour;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Size;
use App\Models\Unit;
use App\Support\Csv;
use App\Support\CsvImport;
use App\Support\CsvLookup;
use App\Support\Lists\MaterialList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialCsvController extends Controller
{
    /** Export materials as CSV (same search, sort and filters as the list) */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Material::class);

        return Csv::download('materials.csv', ['code', 'name', 'category', 'unit', 'colour', 'size', 'description', 'reorder_level', 'active'], MaterialList::query($request)->lazy()->map(fn (Material $m) => [
            $m->code,
            $m->name,
            $m->category?->name,
            $m->unit?->code,
            $m->colour?->name,
            $m->size?->name,
            $m->description,
            $m->reorder_level,
            $m->active ? 'yes' : 'no',
        ]));
    }

    /**
     * Import materials from CSV
     *
     * Columns `code`, `name`, `category`, `unit`, `colour`, `size`, `description`, `reorder_level`. All or nothing: `errors` lists each bad line.
     */
    public function import(Request $request): JsonResponse
    {
        Gate::authorize('create', Material::class);
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv', 'max:1024']])['file'];
        $fields = StoreMaterialRequest::fields();
        $category = new CsvLookup(MaterialCategory::class, 'name');
        $unit = new CsvLookup(Unit::class, 'code');
        $colour = new CsvLookup(Colour::class, 'name');
        $size = new CsvLookup(Size::class, 'name');

        $report = CsvImport::run($file, [
            'code' => $fields['code'],
            'name' => $fields['name'],
            'category' => ['required', $category->rule()],
            'unit' => ['required', $unit->rule()],
            'colour' => ['nullable', $colour->rule()],
            'size' => ['nullable', $size->rule()],
            'description' => $fields['description'],
            'reorder_level' => $fields['reorder_level'],
        ], function (array $row) use ($category, $unit, $colour, $size): void {
            Material::query()->create([
                'code' => $row['code'],
                'name' => $row['name'],
                'description' => $row['description'],
                'reorder_level' => $row['reorder_level'],
                'material_category_id' => $category->id($row['category']),
                'unit_id' => $unit->id($row['unit']),
                'colour_id' => $colour->id($row['colour']),
                'size_id' => $size->id($row['size']),
            ]);
        }, unique: ['code']);

        return response()->json(['data' => $report], $report['errors'] === [] ? 200 : 422);
    }
}
