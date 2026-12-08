<?php

use App\Models\Lot;
use App\Models\StationPin;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->user = function (string $role, array $attributes = []): User {
        $user = User::factory()->create();
        $user->forceFill($attributes)->save();
        $user->assignRole($role);

        return $user;
    };

    $this->station = ($this->user)('storekeeper', ['is_station' => true]);
    $this->staff = ($this->user)('storekeeper');
    $this->actingAs($this->staff, 'api')->patchJson('/api/v1/me', ['pin' => '4821', 'current_password' => 'password'])->assertOk();

    $this->enter = fn (string $pin = '4821') => $this->actingAs($this->station, 'api')->postJson('/api/v1/station/batches', ['user_id' => $this->staff->id, 'pin' => $pin]);

    $this->entry = ['destination_type' => 'office', 'destination' => 'Admin office'];
});

it('keeps only a hash of the PIN, out of the audit log too', function (): void {
    $this->patchJson('/api/v1/me', ['pin' => '1111'])->assertUnprocessable();

    expect(StationPin::query()->firstOrFail()->pin_hash)->not->toContain('4821')
        ->and(DB::table('audit_logs')->where('auditable_type', 'StationPin')->value('new_values'))->not->toContain('$2y$');
});

it('records an entry only inside a PIN batch, as the person who entered the PIN', function (): void {
    $this->actingAs($this->station, 'api')->postJson('/api/v1/issue-requests', $this->entry)->assertUnprocessable()->assertSee('Enter your PIN');
    $this->getJson('/api/v1/station/staff')->assertOk()->assertJsonPath('data.0.id', $this->staff->id)->assertJsonCount(1, 'data');

    $token = ($this->enter)()->assertOk()->json('data.token');
    $this->postJson('/api/v1/issue-requests', $this->entry, ['X-Station-Batch' => $token])->assertCreated()->assertJsonPath('data.requested_by', $this->staff->name);

    expect(DB::table('audit_logs')->where('auditable_type', 'IssueRequest')->value('user_id'))->toBe($this->staff->id);

    $this->deleteJson('/api/v1/station/batches', [], ['X-Station-Batch' => $token])->assertNoContent();
    $this->postJson('/api/v1/issue-requests', $this->entry, ['X-Station-Batch' => $token])->assertUnprocessable();
});

it('ends a batch with time and when the PIN is removed', function (): void {
    $token = ($this->enter)()->json('data.token');
    $this->travel(6)->minutes();
    $this->postJson('/api/v1/issue-requests', $this->entry, ['X-Station-Batch' => $token])->assertUnprocessable();

    $token = ($this->enter)()->json('data.token');
    StationPin::query()->delete();
    $this->postJson('/api/v1/issue-requests', $this->entry, ['X-Station-Batch' => $token])->assertUnprocessable();
});

it('locks the PIN after five wrong tries', function (): void {
    foreach (range(1, 5) as $try) {
        ($this->enter)('0000')->assertUnprocessable();
    }

    ($this->enter)()->assertUnprocessable()->assertSee('Too many wrong tries');
    expect(DB::table('audit_logs')->where('event', 'pin_locked')->count())->toBe(1);

    $this->travel(16)->minutes();
    ($this->enter)()->assertOk();
});

it('keeps a station to store entries, whatever its roles', function (): void {
    $this->station->syncRoles(['admin']);
    $token = ($this->enter)()->json('data.token');
    $headers = ['X-Station-Batch' => $token];

    $this->postJson('/api/v1/buyers', ['code' => 'B', 'name' => 'B'], $headers)->assertForbidden();
    $this->patchJson('/api/v1/me', ['name' => 'Other'], $headers)->assertForbidden();
    $id = $this->postJson('/api/v1/issue-requests', $this->entry, $headers)->assertCreated()->json('data.id');
    $this->patchJson("/api/v1/issue-requests/{$id}/status", ['status' => 'approved'], $headers)->assertForbidden();
    $this->patchJson('/api/v1/me', ['pin' => '1111', 'current_password' => 'password'], $headers)->assertForbidden();
});

it('gives station screens to station accounts only and lets an administrator manage PINs', function (): void {
    $this->actingAs($this->staff, 'api')->getJson('/api/v1/station/staff')->assertForbidden();

    $this->actingAs(($this->user)('admin'), 'api');
    $this->patchJson("/api/v1/users/{$this->staff->id}", ['pin' => '12'])->assertUnprocessable();
    $this->deleteJson("/api/v1/users/{$this->staff->id}/pin")->assertNoContent();
    $this->patchJson("/api/v1/users/{$this->staff->id}", ['pin' => '999999'])->assertOk()->assertJsonPath('data.has_pin', true);
    $this->patchJson("/api/v1/users/{$this->staff->id}", ['is_station' => true])->assertOk()->assertJsonPath('data.has_pin', false);
});

it('reports movement, stock age and valuation from demo data that is added once', function (): void {
    ($this->user)((string) config('access.superadmin_role'));
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);
    expect(Lot::query()->count())->toBe(3);

    $this->actingAs(($this->user)('store_manager'), 'api');
    $from = now()->subDays(60)->toDateString();
    $this->getJson("/api/v1/reports/movement?from={$from}")->assertOk()
        ->assertJsonPath('data.0.code', 'DEMO-FAB-1')->assertJsonPath('data.0.received', '2000.0000')->assertJsonPath('data.0.issued', '1600.0000')->assertJsonPath('data.0.closing', '400.0000');
    $this->getJson('/api/v1/reports/stock-age')->assertOk()->assertJsonPath('data.0.days_30', '400.0000');
    $this->get('/api/v1/reports/movement/export')->assertOk();

    $this->actingAs(($this->user)('general_manager'), 'api')->getJson('/api/v1/reports/valuation')->assertOk()->assertJsonPath('data.0.division', 'fabric')->assertJsonPath('data.0.value', '12800000');
    $this->actingAs(($this->user)('storekeeper'), 'api')->getJson('/api/v1/reports/valuation')->assertForbidden();
});

it('refuses to change the payments register in the database', function (): void {
    ($this->user)((string) config('access.superadmin_role'));
    $this->seed(DemoSeeder::class);

    expect(fn () => DB::table('payment_allocations')->update(['amount' => 1]))->toThrow(QueryException::class);
});

it('refuses to return to a supplier a lot that never had one', function (): void {
    ($this->user)((string) config('access.superadmin_role'));
    $this->seed(DemoSeeder::class);
    $lot = Lot::query()->whereNull('supplier_id')->firstOrFail();

    $this->actingAs(($this->user)('store_manager'), 'api')
        ->postJson("/api/v1/lots/{$lot->id}/returns", ['location_id' => $lot->entries()->value('location_id'), 'quantity' => '1', 'returned_date' => now()->toDateString(), 'reason' => 'Wrong goods'])
        ->assertUnprocessable()->assertSee('did not come from a supplier');
});
