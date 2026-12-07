<?php

use App\Models\AuditLog;
use App\Models\Buyer;
use App\Models\Certification;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Supplier;
use App\Models\SupplierMaterial;
use App\Models\Unit;
use App\Models\UnitConversion;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** route => [permission module, model, a valid payload, a change] */
function masterModules(): array
{
    $unit = fn (string $code) => Unit::query()->firstOrCreate(['code' => $code], ['name' => "Unit {$code}"])->id;
    $category = fn () => MaterialCategory::query()->firstOrCreate(['name' => 'Cat'], ['division' => 'fabric'])->id;
    $material = fn () => Material::query()->create(['code' => 'M-1', 'name' => 'Poplin', 'material_category_id' => $category(), 'unit_id' => $unit('m')])->id;
    $supplier = fn () => Supplier::query()->create(['code' => 'S-1', 'name' => 'Mill'])->id;

    return [
        'units' => ['units', 'Unit', fn () => ['code' => 'bx', 'name' => 'Box'], ['name' => 'Big box']],
        'unit-conversions' => ['unit_conversions', 'UnitConversion', fn () => ['from_unit_id' => $unit('a'), 'to_unit_id' => $unit('b'), 'factor' => '2.5'], ['factor' => '3']],
        'material-categories' => ['material_categories', 'MaterialCategory', fn () => ['name' => 'Lace', 'division' => 'trims'], ['name' => 'Laces']],
        'colours' => ['colours', 'Colour', fn () => ['name' => 'Navy'], ['code' => '19-4027']],
        'sizes' => ['sizes', 'Size', fn () => ['name' => 'XL', 'sort' => 4], ['sort' => 5]],
        'certifications' => ['certifications', 'Certification', fn () => ['name' => 'Fair Trade'], ['active' => false]],
        'materials' => ['materials', 'Material', fn () => ['code' => 'F-1', 'name' => 'Twill', 'material_category_id' => $category(), 'unit_id' => $unit('m'), 'reorder_level' => '10.5'], ['name' => 'Twill 2']],
        'buyers' => ['buyers', 'Buyer', fn () => ['code' => 'B-1', 'name' => 'Acme'], ['country' => 'Norway']],
        'suppliers' => ['suppliers', 'Supplier', fn () => ['code' => 'S-2', 'name' => 'Trims Ltd'], ['phone' => '01']],
        'supplier-materials' => ['supplier_materials', 'SupplierMaterial', fn () => ['supplier_id' => $supplier(), 'material_id' => $material()], ['quality' => 'A']],
    ];
}

it('guards, creates, lists, offers as options, edits, audits and deletes every master data list', function (string $route) {
    [$module, $model, $payload, $change] = masterModules()[$route];
    $url = "/api/v1/{$route}";

    $this->getJson($url)->assertUnauthorized();
    actingAsRole('nobody');
    $this->getJson($url)->assertForbidden();
    $this->getJson("{$url}/options")->assertForbidden();
    $this->postJson($url, [])->assertForbidden();

    actingAsRole('manager', ["{$module}.view", "{$module}.create", "{$module}.update", "{$module}.delete"]);
    $this->postJson($url, [])->assertUnprocessable();
    $id = $this->postJson($url, $payload())->assertCreated()->json('data.id');
    $this->getJson($url)->assertOk()->assertJsonFragment(['id' => $id]);
    $this->getJson("{$url}/options")->assertOk()->assertJsonFragment(['id' => $id]);
    $this->patchJson("{$url}/{$id}", $change)->assertOk();
    $this->deleteJson("{$url}/{$id}")->assertNoContent();

    expect(AuditLog::query()->where('auditable_type', $model)->where('auditable_id', $id)->orderBy('id')->pluck('event')->all())->toBe(['created', 'updated', 'deleted']);
})->with(['units', 'unit-conversions', 'material-categories', 'colours', 'sizes', 'certifications', 'materials', 'buyers', 'suppliers', 'supplier-materials']);

it('treats codes as unique whatever their letter case', function () {
    actingAsRole('manager', ['buyers.create', 'buyers.update']);
    $id = $this->postJson('/api/v1/buyers', ['code' => 'Ab-1', 'name' => 'One'])->assertCreated()->json('data.id');

    $this->postJson('/api/v1/buyers', ['code' => 'AB-1', 'name' => 'Two'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['code']]]);
    $this->patchJson("/api/v1/buyers/{$id}", ['code' => 'AB-1'])->assertOk();
});

it('refuses a conversion to the same unit or one already defined either way', function () {
    actingAsRole('manager', ['unit_conversions.create', 'unit_conversions.update']);
    [$a, $b] = [Unit::query()->create(['code' => 'a', 'name' => 'A'])->id, Unit::query()->create(['code' => 'b', 'name' => 'B'])->id];

    $this->postJson('/api/v1/unit-conversions', ['from_unit_id' => $a, 'to_unit_id' => $a, 'factor' => '1'])->assertUnprocessable();
    $id = $this->postJson('/api/v1/unit-conversions', ['from_unit_id' => $a, 'to_unit_id' => $b, 'factor' => '0.9144'])
        ->assertCreated()->assertJsonPath('data.factor', '0.914400')->json('data.id');
    $this->postJson('/api/v1/unit-conversions', ['from_unit_id' => $b, 'to_unit_id' => $a, 'factor' => '2'])->assertUnprocessable();
    $this->patchJson("/api/v1/unit-conversions/{$id}", ['factor' => '0.9'])->assertOk();
});

it('refuses a repeated catalogue line, and keeps a record that is in use', function () {
    actingAsRole('manager', ['supplier_materials.create', 'suppliers.delete']);
    [, , $payload] = masterModules()['supplier-materials'];
    $line = $payload();

    $this->postJson('/api/v1/supplier-materials', $line)->assertCreated();
    $this->postJson('/api/v1/supplier-materials', $line)->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['material_id']]]);
    $this->postJson('/api/v1/supplier-materials', [...$line, 'quality' => 'B'])->assertCreated();
    // Last: a refused delete leaves the test's transaction unusable.
    $this->deleteJson("/api/v1/suppliers/{$line['supplier_id']}")->assertConflict()->assertJsonPath('error.code', 'in_use');
});

it('imports materials by naming their category and unit, all or nothing', function () {
    actingAsRole('manager', ['materials.create', 'materials.view']);
    MaterialCategory::query()->create(['name' => 'Fabric', 'division' => 'fabric']);
    Unit::query()->create(['code' => 'm', 'name' => 'Metre']);
    $csv = fn (string $body) => UploadedFile::fake()->createWithContent('m.csv', "code,name,category,unit,colour,size,description,reorder_level\n{$body}");

    $this->postJson('/api/v1/materials/import', ['file' => $csv("F-1,Poplin,fabric,M,,,,12.5\nF-2,Twill,Nothing,m,,,,x\n")])
        ->assertUnprocessable()->assertJsonPath('data.errors.0.line', 3);
    expect(Material::query()->count())->toBe(0);

    $this->postJson('/api/v1/materials/import', ['file' => $csv("F-1,Poplin,fabric,M,,,,12.5\n")])->assertOk()->assertJsonPath('data.imported', 1);
    expect(Material::query()->sole()->reorder_level)->toBe('12.5000');

    $export = $this->get('/api/v1/materials/export')->assertOk()->streamedContent();
    expect($export)->toContain('F-1,Poplin,Fabric,m');
});

it('imports buyers, suppliers and catalogue lines', function () {
    actingAsRole('manager', ['buyers.create', 'suppliers.create', 'supplier_materials.create']);
    $csv = fn (string $body) => UploadedFile::fake()->createWithContent('x.csv', $body);
    $party = "code,name,country,contact_person,phone,email,address\nP-1,One,,,,,\n";

    $this->postJson('/api/v1/buyers/import', ['file' => $csv($party)])->assertOk();
    $this->postJson('/api/v1/suppliers/import', ['file' => $csv($party)])->assertOk();
    $category = MaterialCategory::query()->create(['name' => 'Fabric', 'division' => 'fabric'])->id;
    $unit = Unit::query()->create(['code' => 'm', 'name' => 'Metre'])->id;
    Material::query()->create(['code' => 'F-1', 'name' => 'Poplin', 'material_category_id' => $category, 'unit_id' => $unit]);

    $line = "supplier,material,quality,certification\np-1,f-1,A,\n";
    $this->postJson('/api/v1/supplier-materials/import', ['file' => $csv($line)])->assertOk();
    $this->postJson('/api/v1/supplier-materials/import', ['file' => $csv($line)])->assertUnprocessable();

    expect([Buyer::query()->count(), Supplier::query()->count(), SupplierMaterial::query()->count()])->toBe([1, 1, 1]);
});

it('seeds starting records once and never brings back a deleted one', function () {
    $this->seed(DatabaseSeeder::class);
    $menus = DB::table('menus')->count();
    expect([Unit::query()->count(), UnitConversion::query()->count(), Certification::query()->count()])->toBe([10, 4, 5]);

    Certification::query()->where('key', 'gots')->sole()->delete();
    $this->seed(DatabaseSeeder::class);

    expect(Certification::query()->where('key', 'gots')->exists())->toBeFalse()
        ->and(DB::table('menus')->count())->toBe($menus);
});

it('knows which record is being edited on the two-word routes', function () {
    actingAsRole('manager', ['material_categories.update', 'supplier_materials.create', 'supplier_materials.update']);
    $category = MaterialCategory::query()->create(['name' => 'Lace', 'division' => 'trims']);
    // Saving the form unchanged must not report its own name as taken.
    $this->patchJson("/api/v1/material-categories/{$category->id}", ['name' => 'Lace', 'division' => 'trims'])->assertOk();

    [, , $payload] = masterModules()['supplier-materials'];
    $line = $payload();
    $this->postJson('/api/v1/supplier-materials', $line)->assertCreated();
    $second = $this->postJson('/api/v1/supplier-materials', [...$line, 'quality' => 'B'])->assertCreated()->json('data.id');

    $this->patchJson("/api/v1/supplier-materials/{$second}", ['quality' => null])->assertUnprocessable();
    $this->patchJson("/api/v1/supplier-materials/{$second}", ['quality' => 'B'])->assertOk();
});
