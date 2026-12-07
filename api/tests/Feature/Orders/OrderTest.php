<?php

use App\Models\AuditLog;
use App\Models\Buyer;
use App\Models\Certification;
use App\Models\Colour;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Order;
use App\Models\Size;
use App\Models\Style;
use App\Models\Unit;
use App\Support\BatchSplitter;

/** A style using fabric (all garments) and a size label (size M only), two colours and two sizes. */
function orderFixtures(): array
{
    $category = MaterialCategory::query()->create(['name' => 'Fabric', 'division' => 'fabric'])->id;
    $unit = Unit::query()->create(['code' => 'm', 'name' => 'Metre'])->id;
    $material = fn (string $code) => Material::query()->create(['code' => $code, 'name' => $code, 'material_category_id' => $category, 'unit_id' => $unit])->id;
    [$navy, $white] = [Colour::query()->create(['name' => 'Navy'])->id, Colour::query()->create(['name' => 'White'])->id];
    [$m, $l] = [Size::query()->create(['name' => 'M'])->id, Size::query()->create(['name' => 'L'])->id];
    $style = Style::query()->create(['code' => 'ST-1', 'name' => 'Polo']);
    $fabric = $material('FAB');
    $label = $material('LBL');
    $style->bomLines()->create(['material_id' => $fabric, 'consumption' => '1.2345', 'wastage_percent' => '3.5']);
    $style->bomLines()->create(['material_id' => $label, 'size_id' => $m, 'consumption' => '1', 'wastage_percent' => '0']);

    return compact('navy', 'white', 'm', 'l', 'style', 'fabric', 'label') + ['buyer' => Buyer::query()->create(['code' => 'B1', 'name' => 'Acme'])->id];
}

function merchandiser(): void
{
    actingAsRole('merch', ['orders.view', 'orders.create', 'orders.update', 'orders.delete', 'order_plans.view', 'order_plans.update', 'styles.view', 'styles.create', 'styles.update']);
}

it('copies the style bill of materials into a new order and works out what it needs', function () {
    $f = orderFixtures();
    merchandiser();
    $certification = Certification::query()->create(['key' => 'gots', 'name' => 'GOTS'])->id;

    $id = $this->postJson('/api/v1/orders', ['number' => 'PO-1', 'buyer_id' => $f['buyer'], 'style_id' => $f['style']->id, 'order_date' => '2026-12-07', 'ship_date' => '2027-02-01', 'certification_ids' => [$certification]])
        ->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.certification_ids', [$certification])->json('data.id');

    $this->putJson("/api/v1/orders/{$id}/lines", ['lines' => [
        ['colour_id' => $f['navy'], 'size_id' => $f['m'], 'quantity' => 100],
        ['colour_id' => $f['white'], 'size_id' => $f['l'], 'quantity' => 51],
    ]])->assertOk()->assertJsonPath('data.total_quantity', 151);

    // A later style edit does not reach the order.
    $this->putJson("/api/v1/styles/{$f['style']->id}/bom", ['lines' => [['material_id' => $f['fabric'], 'consumption' => '9']]])->assertOk();

    $plan = $this->getJson("/api/v1/orders/{$id}/plan")->assertOk();
    // 151 x 1.2345 x 1.035 = 192.9338325, rounded up to 4 decimals; the label only for the 100 size-M pieces.
    $plan->assertJsonPath('data.materials.0.required', '192.9339')->assertJsonPath('data.materials.0.pieces', 151)
        ->assertJsonPath('data.materials.1.required', '100.0000')->assertJsonPath('data.totals.0.required', '192.9339');

    // Taking the style's current list is an explicit act.
    $this->postJson("/api/v1/orders/{$id}/plan/materials/copy")->assertOk()->assertJsonCount(1, 'data.materials')->assertJsonPath('data.materials.0.consumption', '9.0000');

    expect(AuditLog::query()->where('auditable_type', 'Order')->where('event', 'certifications_changed')->count())->toBe(1);
});

it('splits the breakdown into batches of one colour and size, keeping every piece', function () {
    $line = fn (int $size, int $quantity) => ['colour_id' => 1, 'size_id' => $size, 'quantity' => $quantity];
    $batches = BatchSplitter::split([$line(1, 600), $line(2, 301)], 12);

    expect($batches)->toHaveCount(12)
        ->and(array_sum(array_column($batches, 'quantity')))->toBe(901)
        ->and(array_column($batches, 'number'))->toBe(range(1, 12))
        ->and(count(array_filter($batches, fn (array $b) => $b['size_id'] === 1)))->toBe(8)
        // More lines than batches asked for: one batch each. Never an empty batch.
        ->and(BatchSplitter::split([$line(1, 5), $line(2, 5), $line(3, 5)], 2))->toHaveCount(3)
        ->and(BatchSplitter::split([$line(1, 3)], 12))->toHaveCount(3);
});

it('records shade lots and will not split over them', function () {
    $f = orderFixtures();
    merchandiser();
    $id = $this->postJson('/api/v1/orders', ['number' => 'PO-2', 'buyer_id' => $f['buyer'], 'style_id' => $f['style']->id, 'order_date' => '2026-12-07'])->json('data.id');

    $this->postJson("/api/v1/orders/{$id}/plan/batches")->assertUnprocessable();
    $this->putJson("/api/v1/orders/{$id}/lines", ['lines' => [['colour_id' => $f['navy'], 'size_id' => $f['m'], 'quantity' => 120]]])->assertOk();
    $batch = $this->postJson("/api/v1/orders/{$id}/plan/batches")->assertOk()->assertJsonCount(12, 'data.batches')->json('data.batches.0.id');
    $this->patchJson("/api/v1/orders/{$id}/plan/batches/{$batch}", ['shade_lot' => 'A-1'])->assertOk();
    $this->postJson("/api/v1/orders/{$id}/plan/batches", ['count' => 4])->assertUnprocessable();

    // A batch of another order is not found under this one.
    $other = $this->postJson('/api/v1/orders', ['number' => 'PO-3', 'buyer_id' => $f['buyer'], 'style_id' => $f['style']->id, 'order_date' => '2026-12-07'])->json('data.id');
    $this->patchJson("/api/v1/orders/{$other}/plan/batches/{$batch}", ['shade_lot' => 'B'])->assertNotFound();
});

it('follows the status flow and locks a finished order', function () {
    $f = orderFixtures();
    merchandiser();
    $order = ['number' => 'PO-4', 'buyer_id' => $f['buyer'], 'style_id' => $f['style']->id, 'order_date' => '2026-12-07'];
    $id = $this->postJson('/api/v1/orders', $order)->json('data.id');
    $url = "/api/v1/orders/{$id}";

    $this->postJson('/api/v1/orders', [...$order, 'number' => 'po-4'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['number']]]);
    $this->patchJson($url, ['ship_date' => '2026-01-01'])->assertUnprocessable();
    $this->patchJson("{$url}/status", ['status' => 'confirmed'])->assertUnprocessable();
    $this->putJson("{$url}/lines", ['lines' => [['colour_id' => $f['navy'], 'size_id' => $f['m'], 'quantity' => 10]]])->assertOk();
    $this->patchJson("{$url}/status", ['status' => 'closed'])->assertUnprocessable();
    $this->patchJson("{$url}/status", ['status' => 'confirmed'])->assertOk()->assertJsonPath('data.next_statuses', ['closed', 'cancelled']);
    $this->putJson("{$url}/lines", ['lines' => []])->assertUnprocessable();
    $this->deleteJson($url)->assertUnprocessable();
    $this->patchJson("{$url}/status", ['status' => 'closed'])->assertOk();
    $this->patchJson($url, ['notes' => 'late'])->assertUnprocessable();
    $this->putJson("{$url}/lines", ['lines' => []])->assertUnprocessable();
    $this->patchJson("{$url}/plan", ['materials_due' => '2027-01-01'])->assertUnprocessable();
});

it('refuses a material listed twice for the same colour and size', function () {
    $f = orderFixtures();
    merchandiser();
    $line = ['material_id' => $f['fabric'], 'consumption' => '1'];

    $this->putJson("/api/v1/styles/{$f['style']->id}/bom", ['lines' => [$line, $line]])->assertUnprocessable();
    $this->putJson("/api/v1/styles/{$f['style']->id}/bom", ['lines' => [$line, [...$line, 'colour_id' => $f['navy']]]])->assertOk()->assertJsonCount(2, 'data.bom_lines');
});

it('guards orders, plans and styles by permission', function () {
    $f = orderFixtures();
    $order = new Order(['number' => 'PO-5', 'buyer_id' => $f['buyer'], 'style_id' => $f['style']->id, 'order_date' => '2026-12-07']);
    $order->save();
    $this->getJson('/api/v1/orders')->assertUnauthorized();

    actingAsRole('reader', ['orders.view']);
    $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/orders/{$order->id}/plan")->assertForbidden();
    $this->putJson("/api/v1/orders/{$order->id}/lines", ['lines' => []])->assertForbidden();
    $this->patchJson("/api/v1/orders/{$order->id}/status", ['status' => 'cancelled'])->assertForbidden();
    $this->postJson("/api/v1/orders/{$order->id}/plan/batches")->assertForbidden();
    $this->putJson("/api/v1/styles/{$f['style']->id}/bom", ['lines' => []])->assertForbidden();
});
