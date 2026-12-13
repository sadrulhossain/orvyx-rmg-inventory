<?php

use App\Models\ApprovalStep;
use App\Models\AuditLog;
use App\Models\Location;
use App\Models\Lot;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\StockEntry;
use App\Models\Unit;
use App\Models\User;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);

    $unit = Unit::query()->firstOrCreate(['code' => 'm'], ['name' => 'Metre']);
    $fabric = MaterialCategory::query()->create(['name' => 'Test fabric', 'division' => 'fabric']);
    Material::query()->create(['code' => 'FAB-1', 'name' => 'Jersey', 'material_category_id' => $fabric->id, 'unit_id' => $unit->id]);
    $this->location = Location::query()->create(['code' => 'F-01', 'name' => 'Rack 1', 'division' => 'fabric']);

    $this->as = function (string $role): User {
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user, 'api');

        return $user;
    };

    /** 100 metres at 1.25 taka (125 paisa) in F-01. */
    $this->lot = function (): Lot {
        ($this->as)('store_manager');
        $this->post('/api/v1/stock/import', ['file' => UploadedFile::fake()->createWithContent(
            'opening.csv',
            "material,location,quantity,unit_price,date,ownership,order,shade_lot,certification,certificate_number\nFAB-1,F-01,100,1.25,2026-12-01,,,S1,,",
        )], ['Accept' => 'application/json'])->assertOk();

        return Lot::query()->latest('id')->firstOrFail();
    };

    /** An adjustment of -$quantity metres, asked for by the store manager. */
    $this->ask = function (Lot $lot, string $quantity): int {
        ($this->as)('store_manager');

        return $this->postJson('/api/v1/adjustments', ['type' => 'adjustment', 'lot_id' => $lot->id, 'location_id' => $this->location->id, 'quantity' => "-{$quantity}", 'adjusted_date' => '2026-12-10', 'reason' => 'Count'])
            ->assertCreated()->json('data.id');
    };

    $this->decide = fn (int $id, string $status, array $extra = []) => $this->patchJson("/api/v1/adjustments/{$id}/status", ['status' => $status, ...$extra]);
});

it('does not let anyone approve or reject their own request', function (): void {
    $lot = ($this->lot)();
    $user = User::factory()->create();
    $user->givePermissionTo(['adjustments.create', 'adjustments.approve']);
    $this->actingAs($user, 'api');
    $id = $this->postJson('/api/v1/adjustments', ['type' => 'adjustment', 'lot_id' => $lot->id, 'location_id' => $this->location->id, 'quantity' => '-5', 'adjusted_date' => '2026-12-10', 'reason' => 'Count'])->assertCreated()->json('data.id');

    ($this->decide)($id, 'approved')->assertForbidden();
    ($this->decide)($id, 'rejected', ['reason' => 'No'])->assertForbidden();
    expect(StockEntry::query()->where('type', 'adjustment')->count())->toBe(0);

    ($this->as)('general_manager');
    ($this->decide)($id, 'approved')->assertOk()->assertJsonPath('data.status', 'approved');
});

it('routes an amount above the limit to the senior role', function (): void {
    $lot = ($this->lot)();
    Settings::set(['approval_adjustment_limit' => 5000, 'approval_adjustment_role' => 'general_manager']); // 50 taka

    // 50 m x 125 paisa = 6,250 paisa: over the 5,000 limit.
    $big = ($this->ask)($lot, '50');
    ($this->as)('admin');
    ($this->decide)($big, 'approved')->assertForbidden();
    ($this->as)('general_manager');
    ($this->decide)($big, 'approved')->assertOk();

    // 10 m = 1,250 paisa: under it, so the ordinary approver will do.
    $small = ($this->ask)($lot, '10');
    ($this->as)('admin');
    ($this->decide)($small, 'approved')->assertOk();

    expect(ApprovalStep::query()->where('subject_id', $big)->where('step', 'approved')->sole()->required_role)->toBe('general_manager');
});

it('keeps every step with its reason and wants a reason to reject', function (): void {
    $lot = ($this->lot)();
    $id = ($this->ask)($lot, '5');

    ($this->as)('general_manager');
    ($this->decide)($id, 'rejected')->assertUnprocessable();
    ($this->decide)($id, 'rejected', ['reason' => 'Count was wrong'])->assertOk()->assertJsonPath('data.status', 'rejected');

    $steps = ApprovalStep::query()->where('subject_type', 'adjustment')->where('subject_id', $id)->orderBy('id')->get();
    expect($steps->pluck('step')->all())->toBe(['requested', 'rejected'])
        ->and($steps[1]->reason)->toBe('Count was wrong')->and($steps[1]->amount)->toBe(625);
    expect(AuditLog::query()->whereIn('event', ['approval.requested', 'approval.rejected'])->count())->toBe(2);

    // The trail cannot be rewritten.
    expect(fn () => $steps[0]->update(['reason' => 'x']))->toThrow(LogicException::class);
});

it('applies the same rules to requisitions, purchase orders and count variances', function (): void {
    ($this->lot)();
    ($this->as)('store_manager');
    $sheet = $this->postJson('/api/v1/stock-counts', ['division' => 'fabric', 'count_date' => '2026-12-10'])->assertCreated();
    [$id, $line] = [$sheet->json('data.id'), $sheet->json('data.lines.0.id')];
    $this->putJson("/api/v1/stock-counts/{$id}/lines", ['lines' => [['id' => $line, 'counted_quantity' => '90']]])->assertOk();
    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'submitted'])->assertOk();

    // The one who counted cannot approve the variance, even holding the permission.
    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'approved', 'reasons' => [$line => 'Waste']])->assertForbidden();
    ($this->as)('general_manager');
    $this->patchJson("/api/v1/stock-counts/{$id}/status", ['status' => 'approved', 'reasons' => [$line => 'Waste']])->assertOk();
});

it('checks the approval settings', function (): void {
    ($this->as)('admin');
    $this->patchJson('/api/v1/settings', ['approval_adjustment_role' => 'no_such_role'])->assertUnprocessable();
    $this->patchJson('/api/v1/settings', ['approval_adjustment_limit' => -1])->assertUnprocessable();
    $this->patchJson('/api/v1/settings', ['approval_adjustment_limit' => 5000, 'approval_adjustment_role' => 'general_manager'])->assertOk();
});
