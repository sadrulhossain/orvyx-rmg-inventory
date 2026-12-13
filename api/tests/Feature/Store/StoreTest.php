<?php

use App\Models\Buyer;
use App\Models\Certification;
use App\Models\Location;
use App\Models\Lot;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Order;
use App\Models\StockEntry;
use App\Models\Style;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);

    $unit = Unit::query()->firstOrCreate(['code' => 'm'], ['name' => 'Metre']);
    $fabric = MaterialCategory::query()->create(['name' => 'Test fabric', 'division' => 'fabric']);
    $this->material = Material::query()->create(['code' => 'FAB-1', 'name' => 'Jersey', 'material_category_id' => $fabric->id, 'unit_id' => $unit->id, 'reorder_level' => '50']);
    $this->location = Location::query()->create(['code' => 'F-01', 'name' => 'Rack 1', 'division' => 'fabric']);
    $this->other = Location::query()->create(['code' => 'F-02', 'name' => 'Rack 2', 'division' => 'fabric']);
    $buyer = Buyer::query()->create(['code' => 'BUY-1', 'name' => 'Buyer']);
    $style = Style::query()->create(['code' => 'ST-1', 'name' => 'Tee', 'buyer_id' => $buyer->id]);
    $this->order = Order::query()->create(['number' => 'O-1', 'buyer_id' => $buyer->id, 'style_id' => $style->id, 'order_date' => '2026-12-01']);

    $this->as = function (string $role): User {
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user, 'api');

        return $user;
    };

    $this->import = fn (string $rows) => $this->post('/api/v1/stock/import', ['file' => UploadedFile::fake()->createWithContent(
        'opening.csv',
        "material,location,quantity,unit_price,date,ownership,order,shade_lot,certification,certificate_number\n{$rows}",
    )], ['Accept' => 'application/json']);

    /** A lot of 100 metres at 1.25 taka in F-01. */
    $this->stock = function (): Lot {
        ($this->as)('store_manager');
        ($this->import)('FAB-1,F-01,100,1.25,2026-12-01,,,S1,,')->assertOk();

        return Lot::query()->latest('id')->firstOrFail();
    };

    /** An approved issue request for $quantity metres. */
    $this->approved = function (string $quantity): int {
        ($this->as)('storekeeper');
        $id = $this->postJson('/api/v1/issue-requests', ['destination_type' => 'section', 'destination' => 'Cutting', 'order_id' => $this->order->id])->assertCreated()->json('data.id');
        $this->putJson("/api/v1/issue-requests/{$id}/lines", ['lines' => [['material_id' => $this->material->id, 'quantity' => $quantity]]])->assertOk();
        $this->patchJson("/api/v1/issue-requests/{$id}/status", ['status' => 'submitted'])->assertOk();
        $this->patchJson("/api/v1/issue-requests/{$id}/status", ['status' => 'approved'])->assertForbidden();
        ($this->as)('store_manager');
        $this->patchJson("/api/v1/issue-requests/{$id}/status", ['status' => 'approved'])->assertOk();
        ($this->as)('storekeeper');

        return $id;
    };

    $this->issue = fn (int $request, Lot $lot, string $quantity) => $this->postJson("/api/v1/issue-requests/{$request}/issue", [
        'issued_date' => '2026-12-08', 'lines' => [['lot_id' => $lot->id, 'location_id' => $this->location->id, 'quantity' => $quantity]],
    ]);
});

it('loads opening stock once and reports stock and value', function (): void {
    ($this->stock)();
    ($this->import)('FAB-1,F-01,100,1.25,2026-12-01,,,,,')->assertUnprocessable();

    $this->getJson('/api/v1/stock?search=FAB')->assertOk()->assertJsonPath('data.0.balance', '100.0000')->assertJsonPath('data.0.value', 12500)->assertJsonPath('data.0.low', false);
    $this->getJson('/api/v1/stock-entries?type=opening')->assertOk()->assertJsonCount(1, 'data');
    $this->get('/api/v1/stock/export')->assertOk();

    ($this->as)('storekeeper');
    $this->getJson('/api/v1/stock')->assertOk()->assertJsonMissingPath('data.0.value');
    ($this->import)('FAB-1,F-01,1,,2026-12-01,,,,,')->assertForbidden();
});

it('issues only an approved request, within it and within stock, and takes returns back', function (): void {
    $lot = ($this->stock)();
    $request = ($this->approved)('60');

    ($this->issue)($request, $lot, '60.0001')->assertUnprocessable();
    expect(StockEntry::query()->where('type', 'issue')->count())->toBe(0);

    $response = ($this->issue)($request, $lot, '60')->assertCreated();
    ($this->issue)($request, $lot, '1')->assertUnprocessable();

    $issue = $response->json('data.id');
    $line = $response->json('data.lines.0.id');
    $back = ['location_id' => $this->other->id, 'returned_date' => '2026-12-08'];
    $this->postJson("/api/v1/issues/{$issue}/lines/{$line}/returns", [...$back, 'quantity' => '60.0001'])->assertUnprocessable();
    $this->postJson("/api/v1/issues/{$issue}/lines/{$line}/returns", [...$back, 'quantity' => '5'])->assertOk()->assertJsonPath('data.lines.0.returns.0.quantity', '5.0000');

    expect(StockEntry::query()->sum('quantity'))->toBe('45.0000')
        ->and(StockEntry::query()->where('type', 'return')->value('order_id'))->toBe($this->order->id);
});

it('tells stock watchers once when a material falls below its reorder level', function (): void {
    $lot = ($this->stock)();
    $watcher = ($this->as)('purchase_officer');
    $request = ($this->approved)('60');
    ($this->issue)($request, $lot, '60')->assertCreated();

    $this->actingAs($watcher, 'api');
    expect($this->getJson('/api/v1/me/notifications')->assertOk()->getContent())->toContain('below its reorder level');
});

it('needs an order for a section and refuses lots that do not meet its certification or failed inspection', function (): void {
    $lot = ($this->stock)();
    ($this->as)('storekeeper');
    $this->postJson('/api/v1/issue-requests', ['destination_type' => 'section', 'destination' => 'Cutting'])->assertUnprocessable();

    $gots = Certification::query()->firstOrFail();
    $this->order->certifications()->attach($gots->id);
    $request = ($this->approved)('10');

    expect($this->getJson("/api/v1/issue-requests/{$request}/available")->assertOk()->json('data.0.refusal'))->toContain($gots->name);
    ($this->issue)($request, $lot, '10')->assertUnprocessable();

    $lot->forceFill(['certification_id' => $gots->id, 'inspection_result' => 'failed'])->save();
    ($this->issue)($request, $lot, '10')->assertUnprocessable();

    $lot->forceFill(['inspection_result' => 'passed'])->save();
    ($this->issue)($request, $lot, '10')->assertCreated();
});

it('moves stock between locations and changes it by adjustment only on approval', function (): void {
    $lot = ($this->stock)();
    $this->postJson("/api/v1/lots/{$lot->id}/transfers", ['from_location_id' => $this->location->id, 'to_location_id' => $this->other->id, 'quantity' => '30', 'transferred_date' => '2026-12-08'])
        ->assertOk()->assertJsonPath('data.balance', '100.0000')->assertJsonPath('data.balances.1.quantity', '30.0000');

    $damage = ['type' => 'damage', 'lot_id' => $lot->id, 'location_id' => $this->other->id, 'quantity' => '4', 'adjusted_date' => '2026-12-08', 'reason' => 'Water'];
    $this->postJson('/api/v1/adjustments', [...$damage, 'quantity' => '-4'])->assertUnprocessable();
    $first = $this->postJson('/api/v1/adjustments', $damage)->assertCreated()->json('data.id');
    $second = $this->postJson('/api/v1/adjustments', [...$damage, 'type' => 'adjustment', 'quantity' => '-27'])->assertCreated()->json('data.id');
    $this->patchJson("/api/v1/adjustments/{$first}/status", ['status' => 'approved'])->assertForbidden();
    expect(StockEntry::query()->sum('quantity'))->toBe('100.0000');

    ($this->as)('general_manager');
    $this->patchJson("/api/v1/adjustments/{$first}/status", ['status' => 'approved'])->assertOk();
    // Only 26 are left on that rack.
    $this->patchJson("/api/v1/adjustments/{$second}/status", ['status' => 'approved'])->assertUnprocessable();
    $this->patchJson("/api/v1/adjustments/{$second}/status", ['status' => 'rejected', 'reason' => 'Entered twice'])->assertOk();

    expect(StockEntry::query()->sum('quantity'))->toBe('96.0000');
});

it('receives finished goods and scrap but not bought materials', function (): void {
    $category = MaterialCategory::query()->create(['name' => 'Test scrap', 'division' => 'scrap']);
    $scrap = Material::query()->create(['code' => 'SCR-1', 'name' => 'Cuttings', 'material_category_id' => $category->id, 'unit_id' => $this->material->unit_id]);
    $receipt = ['location_id' => $this->location->id, 'quantity' => '3.5', 'received_date' => '2026-12-08', 'source' => 'Cutting'];

    ($this->as)('storekeeper');
    $this->postJson('/api/v1/store-receipts', [...$receipt, 'material_id' => $this->material->id])->assertUnprocessable();
    $this->postJson('/api/v1/store-receipts', [...$receipt, 'material_id' => $scrap->id, 'order_id' => $this->order->id])->assertCreated()->assertJsonPath('data.order', 'O-1');

    expect(DB::table('stock_entries')->where('material_id', $scrap->id)->sum('quantity'))->toBe('3.5000');
});

it('keeps the store screens from those without the permission and seeds their menus once', function (): void {
    $this->getJson('/api/v1/stock')->assertUnauthorized();
    ($this->as)('viewer');

    foreach (['stock', 'stock-entries', 'issue-requests', 'issues', 'adjustments', 'store-receipts'] as $path) {
        $this->getJson("/api/v1/{$path}")->assertForbidden();
    }

    $count = DB::table('menus')->count();
    $this->seed(DatabaseSeeder::class);
    expect(DB::table('menus')->count())->toBe($count);
});
