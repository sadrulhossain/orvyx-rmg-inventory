<?php

use App\Models\Buyer;
use App\Models\Certification;
use App\Models\Colour;
use App\Models\Location;
use App\Models\Lot;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Order;
use App\Models\OrderPlan;
use App\Models\Size;
use App\Models\StockEntry;
use App\Models\Style;
use App\Models\Unit;
use App\Models\User;
use App\Support\Orders;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

TestResponse::macro('assertJsonValidationErrorsIn', function (array $keys) {
    foreach ($keys as $key) {
        expect(array_key_exists($key, (array) $this->json('error.details')))->toBeTrue("no error for {$key}");
    }

    return $this;
});

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);

    $unit = Unit::query()->firstOrCreate(['code' => 'm'], ['name' => 'Metre']);
    $fabric = MaterialCategory::query()->create(['name' => 'Test fabric', 'division' => 'fabric']);
    $this->material = Material::query()->create(['code' => 'FAB-1', 'name' => 'Jersey', 'material_category_id' => $fabric->id, 'unit_id' => $unit->id]);
    $this->location = Location::query()->create(['code' => 'F-01', 'name' => 'Rack 1', 'division' => 'fabric']);
    $buyer = Buyer::query()->create(['code' => 'BUY-1', 'name' => 'Buyer']);
    $style = Style::query()->create(['code' => 'ST-1', 'name' => 'Tee', 'buyer_id' => $buyer->id]);
    $colour = Colour::query()->create(['name' => 'Navy']);
    $size = Size::query()->create(['name' => 'M', 'sort' => 1]);

    /** An order of 100 pieces whose plan needs 100 metres of the material. */
    $this->makeOrder = function (string $number) use ($buyer, $style, $colour, $size): Order {
        $order = Order::query()->create(['number' => $number, 'buyer_id' => $buyer->id, 'style_id' => $style->id, 'order_date' => '2026-12-01']);
        $order->lines()->create(['colour_id' => $colour->id, 'size_id' => $size->id, 'quantity' => 100]);
        $plan = new OrderPlan;
        $plan->forceFill(['order_id' => $order->id])->save();
        $plan->materials()->create(['material_id' => $this->material->id, 'consumption' => '1', 'wastage_percent' => '0']);

        return $order;
    };
    $this->orderA = ($this->makeOrder)('O-A');
    $this->orderB = ($this->makeOrder)('O-B');

    $this->as = function (string $role): User {
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user, 'api');

        return $user;
    };

    /** A lot of 100 metres in F-01. */
    $this->stock = function (): Lot {
        ($this->as)('store_manager');
        $this->post('/api/v1/stock/import', ['file' => UploadedFile::fake()->createWithContent(
            'opening.csv',
            "material,location,quantity,unit_price,date,ownership,order,shade_lot,certification,certificate_number\nFAB-1,F-01,100,1.25,2026-12-01,,,S1,,",
        )], ['Accept' => 'application/json'])->assertOk();

        return Lot::query()->latest('id')->firstOrFail();
    };

    $this->balance = fn (Lot $lot): string => (string) StockEntry::query()->where('lot_id', $lot->id)->sum('quantity');

    /** An approved issue of $quantity to $order, tried against $lot. */
    $this->issueTo = function (Order $order, Lot $lot, string $quantity) {
        ($this->as)('storekeeper');
        $id = $this->postJson('/api/v1/issue-requests', ['destination_type' => 'section', 'destination' => 'Cutting', 'order_id' => $order->id])->assertCreated()->json('data.id');
        $this->putJson("/api/v1/issue-requests/{$id}/lines", ['lines' => [['material_id' => $this->material->id, 'quantity' => $quantity]]])->assertOk();
        $this->patchJson("/api/v1/issue-requests/{$id}/status", ['status' => 'submitted'])->assertOk();
        ($this->as)('store_manager');
        $this->patchJson("/api/v1/issue-requests/{$id}/status", ['status' => 'approved'])->assertOk();
        ($this->as)('storekeeper');

        return $this->postJson("/api/v1/issue-requests/{$id}/issue", [
            'issued_date' => '2026-12-08', 'lines' => [['lot_id' => $lot->id, 'location_id' => $this->location->id, 'quantity' => $quantity]],
        ]);
    };

    /** A count sheet of the fabric division, made by the storekeeper. */
    $this->sheet = function () {
        ($this->as)('storekeeper');

        return $this->postJson('/api/v1/stock-counts', ['division' => 'fabric', 'count_date' => '2026-12-10']);
    };
});

it('keeps counts and reservations behind their permissions', function (): void {
    $this->getJson('/api/v1/stock-counts')->assertUnauthorized();
    $this->getJson('/api/v1/stock/availability')->assertUnauthorized();

    actingAsRole('nobody');
    $this->getJson('/api/v1/stock-counts')->assertForbidden();
    $this->postJson('/api/v1/stock-counts', [])->assertForbidden();
    $this->getJson("/api/v1/orders/{$this->orderA->id}/reservations")->assertForbidden();
    $this->postJson("/api/v1/orders/{$this->orderA->id}/reservations", [])->assertForbidden();

    ($this->as)('storekeeper');
    $this->postJson("/api/v1/orders/{$this->orderA->id}/reservations", [])->assertForbidden();
});

it('runs a count from sheet to approved variance', function (): void {
    $lot = ($this->stock)();
    $this->postJson('/api/v1/stock-counts', ['count_date' => '2026-12-10'])->assertUnprocessable()->assertJsonValidationErrorsIn(['division']);

    $sheet = ($this->sheet)()->assertCreated()->assertJsonPath('data.status', 'open')->assertJsonCount(1, 'data.lines');
    $id = $sheet->json('data.id');
    $line = $sheet->json('data.lines.0.id');
    $sheet->assertJsonPath('data.lines.0.expected_quantity', null)->assertJsonPath('data.lines.0.variance', null);

    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'submitted'])->assertUnprocessable(); // nothing counted yet
    $this->putJson("/api/v1/stock-counts/{$id}/lines", ['lines' => [['id' => $line, 'counted_quantity' => '95']]])->assertOk()->assertJsonPath('data.lines.0.expected_quantity', null);
    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'submitted'])->assertOk()
        ->assertJsonPath('data.lines.0.expected_quantity', '100.0000')->assertJsonPath('data.lines.0.variance', '-5.0000');

    $this->putJson("/api/v1/stock-counts/{$id}/lines", ['lines' => [['id' => $line, 'counted_quantity' => '90']]])->assertUnprocessable(); // locked
    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'approved'])->assertForbidden();
    expect(($this->balance)($lot))->toEqual('100.0000');

    ($this->as)('store_manager');
    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'approved'])->assertUnprocessable()->assertJsonValidationErrorsIn(["reasons.{$line}"]);
    expect(($this->balance)($lot))->toEqual('100.0000');

    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'approved', 'reasons' => [$line => 'Cutting waste not booked']])->assertOk()
        ->assertJsonPath('data.status', 'approved')->assertJsonPath('data.lines.0.reason', 'Cutting waste not booked');
    expect(($this->balance)($lot))->toEqual('95.0000');

    $entry = StockEntry::query()->where('type', 'adjustment')->sole();
    expect($entry->source_type)->toBe('StockCountLine')->and($entry->quantity)->toEqual('-5.0000');
    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'approved', 'reasons' => [$line => 'again']])->assertUnprocessable();
    expect(StockEntry::query()->where('type', 'adjustment')->count())->toBe(1);
});

it('posts nothing for a line that matches the ledger and lets a count be rejected', function (): void {
    $lot = ($this->stock)();
    $sheet = ($this->sheet)()->assertCreated();
    [$id, $line] = [$sheet->json('data.id'), $sheet->json('data.lines.0.id')];
    $this->putJson("/api/v1/stock-counts/{$id}/lines", ['lines' => [['id' => $line, 'counted_quantity' => '100']]])->assertOk();
    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'submitted'])->assertOk();
    ($this->as)('store_manager');
    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'approved'])->assertOk();
    expect(StockEntry::query()->where('type', 'adjustment')->count())->toBe(0);

    $other = ($this->sheet)()->assertCreated();
    $this->putJson("/api/v1/stock-counts/{$other->json('data.id')}/lines", ['lines' => [['id' => $other->json('data.lines.0.id'), 'counted_quantity' => '10']]])->assertOk();
    $this->patchJson("/api/v1/stock-counts/{$other->json('data.id')}/status", ['status' => 'submitted'])->assertOk();
    ($this->as)('store_manager');
    $this->patchJson("/api/v1/stock-counts/{$other->json('data.id')}/status", ['status' => 'rejected', 'reason' => 'Counted wrong shelf'])->assertOk();
    expect(($this->balance)($lot))->toEqual('100.0000');
});

it('does not count goods issued while the count was being taken as variance', function (): void {
    $lot = ($this->stock)();
    $sheet = ($this->sheet)()->assertCreated();
    [$id, $line] = [$sheet->json('data.id'), $sheet->json('data.lines.0.id')];

    ($this->issueTo)($this->orderA, $lot, '10')->assertCreated(); // after the sheet was made
    expect(($this->balance)($lot))->toEqual('90.0000');

    ($this->as)('storekeeper');
    $this->putJson("/api/v1/stock-counts/{$id}/lines", ['lines' => [['id' => $line, 'counted_quantity' => '100']]])->assertOk(); // shelves were counted before the issue
    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'submitted'])->assertOk()->assertJsonPath('data.lines.0.variance', '0.0000');
    ($this->as)('store_manager');
    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'approved'])->assertOk();
    expect(($this->balance)($lot))->toEqual('90.0000'); // the issue stands; no phantom adjustment
});

it('refuses a count approval that would take out more than the lot now holds', function (): void {
    $lot = ($this->stock)();
    $sheet = ($this->sheet)()->assertCreated();
    [$id, $line] = [$sheet->json('data.id'), $sheet->json('data.lines.0.id')];
    ($this->issueTo)($this->orderA, $lot, '98')->assertCreated(); // 2 left; the count will say 90
    ($this->as)('storekeeper');
    $this->putJson("/api/v1/stock-counts/{$id}/lines", ['lines' => [['id' => $line, 'counted_quantity' => '90']]])->assertOk();
    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'submitted'])->assertOk();
    ($this->as)('store_manager');
    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'approved', 'reasons' => [$line => 'Missing']])->assertUnprocessable()->assertJsonValidationErrorsIn(['status']);
    expect(($this->balance)($lot))->toEqual('2.0000')->and(StockEntry::query()->where('type', 'adjustment')->count())->toBe(0);
});

it('reserves stock out of the order plan, never more than the plan or the free stock', function (): void {
    ($this->stock)();
    ($this->as)('store_manager');
    $a = "/api/v1/orders/{$this->orderA->id}/reservations";
    $b = "/api/v1/orders/{$this->orderB->id}/reservations";

    $this->getJson($a)->assertOk()->assertJsonPath('data.requirements.0.required', '100.0000')->assertJsonPath('data.requirements.0.available', '100.0000');
    $this->postJson($a, ['material_id' => $this->material->id, 'quantity' => '0'])->assertUnprocessable()->assertJsonValidationErrorsIn(['quantity']);
    $this->postJson($a, ['material_id' => $this->material->id, 'quantity' => '101'])->assertUnprocessable()->assertJsonValidationErrorsIn(['quantity']); // plan needs 100

    $this->postJson($a, ['material_id' => $this->material->id, 'quantity' => '60'])->assertCreated();
    // The last 40 is all that is left for the other order.
    $this->postJson($b, ['material_id' => $this->material->id, 'quantity' => '60'])->assertUnprocessable()->assertJsonValidationErrorsIn(['quantity']);
    $this->postJson($b, ['material_id' => $this->material->id, 'quantity' => '40'])->assertCreated();
    $this->postJson($a, ['material_id' => $this->material->id, 'quantity' => '1'])->assertUnprocessable();

    $this->getJson('/api/v1/stock/availability')->assertOk()
        ->assertJsonPath('data.0.on_hand', '100.0000')->assertJsonPath('data.0.reserved', '100.0000')->assertJsonPath('data.0.available', '0.0000')
        ->assertJsonPath('data.0.locations.0.location', 'F-01');

    $other = Material::query()->create(['code' => 'FAB-2', 'name' => 'Other', 'material_category_id' => $this->material->material_category_id, 'unit_id' => $this->material->unit_id]);
    $this->postJson($a, ['material_id' => $other->id, 'quantity' => '1'])->assertUnprocessable()->assertJsonValidationErrorsIn(['material_id']); // not in the plan
});

it('keeps reserved stock from other orders and lets the order use its own reservation first', function (): void {
    $lot = ($this->stock)();
    ($this->as)('store_manager');
    $this->postJson("/api/v1/orders/{$this->orderA->id}/reservations", ['material_id' => $this->material->id, 'quantity' => '60'])->assertCreated();

    // Order B may take what is free (40), not what A holds.
    ($this->issueTo)($this->orderB, $lot, '50')->assertUnprocessable()->assertJsonValidationErrorsIn(['lines.0.quantity']);
    expect(($this->balance)($lot))->toEqual('100.0000');
    ($this->issueTo)($this->orderB, $lot, '40')->assertCreated();

    // Order A's own reservation is used first, and an issue above it is limited by what is free.
    ($this->issueTo)($this->orderA, $lot, '60')->assertCreated();
    expect(($this->balance)($lot))->toEqual('0.0000');

    ($this->as)('store_manager');
    $this->getJson("/api/v1/orders/{$this->orderA->id}/reservations")->assertJsonPath('data.requirements.0.held', '0.0000'); // fully used
});

it('limits an issue above the reservation to the stock nobody else holds', function (): void {
    $lot = ($this->stock)();
    ($this->as)('store_manager');
    $this->postJson("/api/v1/orders/{$this->orderA->id}/reservations", ['material_id' => $this->material->id, 'quantity' => '30'])->assertCreated();
    $this->postJson("/api/v1/orders/{$this->orderB->id}/reservations", ['material_id' => $this->material->id, 'quantity' => '50'])->assertCreated();

    // A holds 30, B holds 50, 20 is free: A may issue its 30 plus the 20, not one more.
    ($this->issueTo)($this->orderA, $lot, '51')->assertUnprocessable();
    ($this->issueTo)($this->orderA, $lot, '50')->assertCreated();
    expect(($this->balance)($lot))->toEqual('50.0000');
});

it('releases what an order did not use when it closes', function (): void {
    ($this->stock)();
    ($this->as)('store_manager');
    $this->postJson("/api/v1/orders/{$this->orderA->id}/reservations", ['material_id' => $this->material->id, 'quantity' => '100'])->assertCreated();
    $this->postJson("/api/v1/orders/{$this->orderB->id}/reservations", ['material_id' => $this->material->id, 'quantity' => '10'])->assertUnprocessable();

    Orders::setStatus($this->orderA->refresh(), 'closed');
    $this->getJson("/api/v1/orders/{$this->orderA->id}/reservations")->assertJsonPath('data.reservations.0.status', 'released');
    $this->postJson("/api/v1/orders/{$this->orderB->id}/reservations", ['material_id' => $this->material->id, 'quantity' => '10'])->assertCreated();
    $this->postJson("/api/v1/orders/{$this->orderA->id}/reservations", ['material_id' => $this->material->id, 'quantity' => '10'])->assertUnprocessable(); // closed
});

it('releases a reservation by hand', function (): void {
    ($this->stock)();
    ($this->as)('store_manager');
    $id = $this->postJson("/api/v1/orders/{$this->orderA->id}/reservations", ['material_id' => $this->material->id, 'quantity' => '100'])->assertCreated()->json('data.id');
    $this->deleteJson("/api/v1/reservations/{$id}")->assertOk();
    $this->deleteJson("/api/v1/reservations/{$id}")->assertUnprocessable();
    $this->postJson("/api/v1/orders/{$this->orderB->id}/reservations", ['material_id' => $this->material->id, 'quantity' => '100'])->assertCreated();
});

it('keeps a reserved lot for its order and still applies the certified-lot lock', function (): void {
    $lot = ($this->stock)();
    $second = Lot::query()->create(['number' => 'LOT-X', 'material_id' => $this->material->id, 'ownership' => 'own', 'unit_price' => 0, 'received_date' => '2026-12-01']);
    ($this->as)('store_manager');
    $a = "/api/v1/orders/{$this->orderA->id}/reservations";

    $this->postJson($a, ['material_id' => $this->material->id, 'lot_id' => $lot->id, 'quantity' => '70'])->assertCreated();
    // Order B cannot take that lot below what A named, even though the material has other stock.
    ($this->issueTo)($this->orderB, $lot, '40')->assertUnprocessable()->assertJsonValidationErrorsIn(['lines.0.quantity']);
    ($this->issueTo)($this->orderB, $lot, '30')->assertCreated();

    ($this->as)('store_manager');
    $this->postJson($a, ['material_id' => $this->material->id, 'lot_id' => $second->id, 'quantity' => '1'])->assertUnprocessable(); // holds nothing

    $certification = Certification::query()->firstOrCreate(['name' => 'GOTS']);
    $this->orderB->certifications()->attach($certification->id);
    ($this->as)('store_manager');
    $this->postJson("/api/v1/orders/{$this->orderB->id}/reservations", ['material_id' => $this->material->id, 'lot_id' => $lot->id, 'quantity' => '1'])
        ->assertUnprocessable()->assertJsonValidationErrorsIn(['lot_id']);
});
