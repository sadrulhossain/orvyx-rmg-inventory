<?php

use App\Models\Buyer;
use App\Models\Location;
use App\Models\Lot;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\StockEntry;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);

    $unit = Unit::query()->firstOrCreate(['code' => 'm'], ['name' => 'Metre']);
    $category = MaterialCategory::query()->create(['name' => 'Test fabric', 'division' => 'fabric']);
    $this->material = Material::query()->create(['code' => 'FAB-1', 'name' => 'Jersey', 'material_category_id' => $category->id, 'unit_id' => $unit->id]);
    $this->supplier = Supplier::query()->create(['code' => 'SUP-1', 'name' => 'Mill']);
    $this->location = Location::query()->create(['code' => 'F-01', 'name' => 'Fabric rack 1', 'division' => 'fabric']);

    $this->as = function (string $role): User {
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user, 'api');

        return $user;
    };

    /** An approved purchase order for $quantity metres at 125 paisa. */
    $this->approvedOrder = function (string $quantity = '100'): array {
        ($this->as)('purchase_officer');
        $id = $this->postJson('/api/v1/purchase-orders', ['supplier_id' => $this->supplier->id, 'order_date' => '2026-12-07'])->assertCreated()->json('data.id');
        $line = $this->putJson("/api/v1/purchase-orders/{$id}/lines", ['lines' => [['material_id' => $this->material->id, 'quantity' => $quantity, 'unit_price' => 125]]])->assertOk()->json('data.lines.0.id');
        $this->patchJson("/api/v1/purchase-orders/{$id}/status", ['status' => 'submitted'])->assertOk();
        ($this->as)('general_manager');
        $this->patchJson("/api/v1/purchase-orders/{$id}/status", ['status' => 'approved'])->assertOk()->assertJsonPath('data.status', 'approved');

        return [$id, $line];
    };

    $this->checkIn = fn (int $order, array $lines, array $extra = []) => $this->postJson('/api/v1/deliveries', [
        'purchase_order_id' => $order, 'received_date' => '2026-12-07', ...$extra,
        'lines' => array_map(fn (array $line) => ['location_id' => $this->location->id, ...$line], $lines),
    ]);
});

it('keeps a purchase order from being approved by the person who only writes it', function (): void {
    ($this->as)('purchase_officer');
    $id = $this->postJson('/api/v1/purchase-orders', ['supplier_id' => $this->supplier->id, 'order_date' => '2026-12-07'])->json('data.id');
    $this->patchJson("/api/v1/purchase-orders/{$id}/status", ['status' => 'submitted'])->assertUnprocessable();
    $this->putJson("/api/v1/purchase-orders/{$id}/lines", ['lines' => [['material_id' => $this->material->id, 'quantity' => '10', 'unit_price' => 100]]])->assertOk()->assertJsonPath('data.total_amount', 1000);
    $this->patchJson("/api/v1/purchase-orders/{$id}/status", ['status' => 'submitted'])->assertOk();
    $this->patchJson("/api/v1/purchase-orders/{$id}/status", ['status' => 'approved'])->assertForbidden();
    $this->putJson("/api/v1/purchase-orders/{$id}/lines", ['lines' => []])->assertUnprocessable();
});

it('adds goods to stock only when the check-in is approved, and receives in parts', function (): void {
    [$order, $line] = ($this->approvedOrder)();

    ($this->as)('storekeeper');
    $delivery = ($this->checkIn)($order, [
        ['purchase_order_line_id' => $line, 'quantity' => '40.5', 'damaged_quantity' => '2', 'shade_lot' => 'S1'],
        ['purchase_order_line_id' => $line, 'quantity' => '9.5', 'shade_lot' => 'S2'],
    ], ['invoice_number' => 'INV-9', 'invoice_amount' => 6250])->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');

    expect(StockEntry::query()->count())->toBe(0);
    $this->patchJson("/api/v1/deliveries/{$delivery}/status", ['status' => 'approved'])->assertForbidden();

    ($this->as)('store_manager');
    $this->patchJson("/api/v1/deliveries/{$delivery}/status", ['status' => 'approved'])->assertOk()->assertJsonPath('data.invoice', 'INV-9');
    $this->patchJson("/api/v1/deliveries/{$delivery}/status", ['status' => 'approved'])->assertUnprocessable();

    expect(Lot::query()->count())->toBe(2)
        ->and(StockEntry::query()->sum('quantity'))->toBe('50.0000');

    ($this->as)('purchase_officer');
    $this->getJson("/api/v1/purchase-orders/{$order}")->assertOk()
        ->assertJsonPath('data.status', 'partly_received')
        ->assertJsonPath('data.lines.0.received', '50.0000')
        ->assertJsonPath('data.lines.0.outstanding', '50.0000');
    $this->patchJson("/api/v1/purchase-orders/{$order}/status", ['status' => 'cancelled'])->assertUnprocessable();
});

it('refuses more than the order line plus the allowance, counting pending check-ins', function (): void {
    [$order, $line] = ($this->approvedOrder)('100');
    ($this->as)('storekeeper');

    ($this->checkIn)($order, [['purchase_order_line_id' => $line, 'quantity' => '60']])->assertCreated();
    ($this->checkIn)($order, [['purchase_order_line_id' => $line, 'quantity' => '45.0001']])->assertUnprocessable()->assertJsonPath('error.code', 'validation_failed')->assertSee('Only 45.0000 more');
    ($this->checkIn)($order, [['purchase_order_line_id' => $line, 'quantity' => '45']])->assertCreated();
    ($this->checkIn)($order, [['purchase_order_line_id' => $line, 'quantity' => '0']])->assertUnprocessable();
});

it('returns goods to the supplier and lets them be received again', function (): void {
    [$order, $line] = ($this->approvedOrder)('20');
    ($this->as)('store_manager');
    $delivery = ($this->checkIn)($order, [['purchase_order_line_id' => $line, 'quantity' => '20']])->json('data.id');
    $lot = $this->patchJson("/api/v1/deliveries/{$delivery}/status", ['status' => 'approved'])->json('data.lines.0.lot_id');

    $this->postJson("/api/v1/lots/{$lot}/inspections", ['inspected_date' => '2026-12-07', 'result' => 'failed', 'defect_points' => 41])->assertOk()->assertJsonPath('data.inspection_result', 'failed');

    $return = ['location_id' => $this->location->id, 'returned_date' => '2026-12-07', 'reason' => 'Shade out'];
    $this->postJson("/api/v1/lots/{$lot}/returns", [...$return, 'quantity' => '20.0001'])->assertUnprocessable();
    $this->postJson("/api/v1/lots/{$lot}/returns", [...$return, 'quantity' => '5'])->assertOk()->assertJsonPath('data.balance', '15.0000');

    ($this->as)('purchase_officer');
    $this->getJson("/api/v1/purchase-orders/{$order}")->assertJsonPath('data.status', 'partly_received')->assertJsonPath('data.lines.0.outstanding', '5.0000');

    ($this->as)('storekeeper');
    ($this->checkIn)($order, [['purchase_order_line_id' => $line, 'quantity' => '5']])->assertCreated();
});

it('checks in free-issue goods for a buyer without a purchase order', function (): void {
    $buyer = Buyer::query()->create(['code' => 'BUY-1', 'name' => 'Buyer']);
    ($this->as)('store_manager');
    $delivery = $this->postJson('/api/v1/deliveries', ['buyer_id' => $buyer->id, 'received_date' => '2026-12-07', 'lines' => [['material_id' => $this->material->id, 'location_id' => $this->location->id, 'quantity' => '7']]])->assertCreated()->json('data.id');
    $this->patchJson("/api/v1/deliveries/{$delivery}/status", ['status' => 'approved'])->assertOk();

    expect(Lot::query()->firstOrFail()->ownership)->toBe('free_issue');
});

it('never changes the stock ledger', function (): void {
    [$order, $line] = ($this->approvedOrder)('5');
    ($this->as)('store_manager');
    $delivery = ($this->checkIn)($order, [['purchase_order_line_id' => $line, 'quantity' => '5']])->json('data.id');
    $this->patchJson("/api/v1/deliveries/{$delivery}/status", ['status' => 'approved'])->assertOk();
    $entry = StockEntry::query()->firstOrFail();

    expect(fn () => $entry->delete())->toThrow(LogicException::class)
        ->and(fn () => DB::table('stock_entries')->where('id', $entry->id)->update(['quantity' => 1]))->toThrow(QueryException::class);
});

it('asks for an exchange rate on a foreign-currency order and stores stock in BDT', function (): void {
    ($this->as)('purchase_officer');
    $base = ['supplier_id' => $this->supplier->id, 'order_date' => '2026-12-07', 'currency' => 'USD'];
    $this->postJson('/api/v1/purchase-orders', $base)->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['exchange_rate']]]);

    $id = $this->postJson('/api/v1/purchase-orders', [...$base, 'exchange_rate' => '120'])->assertCreated()->json('data.id');
    $line = $this->putJson("/api/v1/purchase-orders/{$id}/lines", ['lines' => [['material_id' => $this->material->id, 'quantity' => '10', 'unit_price' => 125]]])->json('data.lines.0.id');
    $this->patchJson("/api/v1/purchase-orders/{$id}/status", ['status' => 'submitted'])->assertOk();
    ($this->as)('general_manager');
    $this->patchJson("/api/v1/purchase-orders/{$id}/status", ['status' => 'approved'])->assertOk();
    ($this->as)('storekeeper');
    $delivery = ($this->checkIn)($id, [['purchase_order_line_id' => $line, 'quantity' => '10']])->assertCreated()->json('data.id');
    ($this->as)('store_manager');
    $this->patchJson("/api/v1/deliveries/{$delivery}/status", ['status' => 'approved'])->assertOk();

    expect(Lot::query()->first()->unit_price)->toBe(15000)
        ->and(StockEntry::query()->first()->unit_cost)->toBe(15000);
});

it('keeps a BDT order priced as entered', function (): void {
    [$order, $line] = ($this->approvedOrder)();
    ($this->as)('storekeeper');
    $delivery = ($this->checkIn)($order, [['purchase_order_line_id' => $line, 'quantity' => '5']])->assertCreated()->json('data.id');
    ($this->as)('store_manager');
    $this->patchJson("/api/v1/deliveries/{$delivery}/status", ['status' => 'approved'])->assertOk();

    expect(Lot::query()->first()->unit_price)->toBe(125);
});
