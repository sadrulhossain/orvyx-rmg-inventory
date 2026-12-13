<?php

use App\Models\Location;
use App\Models\Lot;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Unit;
use App\Support\Backups;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->dir = sys_get_temp_dir().'/orvyx-backup-test-'.uniqid();
    config(['backup.path' => $this->dir]);
});

afterEach(function (): void {
    if (is_dir($this->dir)) {
        exec('rm -rf '.escapeshellarg($this->dir));
    }
});

it('keeps backups behind their permission', function (): void {
    $this->getJson('/api/v1/backups')->assertUnauthorized();

    actingAsRole('viewer', ['dashboard.view']);
    $this->getJson('/api/v1/backups')->assertForbidden();
    $this->postJson('/api/v1/backups')->assertForbidden();
    $this->postJson('/api/v1/backups/20261214-010101/verify')->assertForbidden();

    actingAsRole('keeper', ['backups.manage']);
    $this->getJson('/api/v1/backups')->assertOk()->assertJsonCount(0, 'data');
    $this->postJson('/api/v1/backups/20261214-010101/verify')->assertNotFound();
    $this->postJson('/api/v1/backups/..%2F..%2Fetc/verify')->assertNotFound();
});

it('gives the same stock and ledger figures after a backup and a test restore', function (): void {
    $this->seed(DatabaseSeeder::class);
    $unit = Unit::query()->firstOrCreate(['code' => 'm'], ['name' => 'Metre']);
    $fabric = MaterialCategory::query()->create(['name' => 'Test fabric', 'division' => 'fabric']);
    Material::query()->create(['code' => 'FAB-1', 'name' => 'Jersey', 'material_category_id' => $fabric->id, 'unit_id' => $unit->id]);
    Location::query()->create(['code' => 'F-01', 'name' => 'Rack 1', 'division' => 'fabric']);
    actingAsRole('keeper', ['backups.manage', 'stock.import']);
    $this->post('/api/v1/stock/import', ['file' => UploadedFile::fake()->createWithContent(
        'opening.csv',
        "material,location,quantity,unit_price,date,ownership,order,shade_lot,certification,certificate_number\nFAB-1,F-01,100,1.25,2026-12-01,,,S1,,\nFAB-1,F-01,40.5,1.30,2026-12-02,,,S2,,",
    )], ['Accept' => 'application/json'])->assertOk();
    $live = Backups::figures();
    expect($live['entries'])->toBe(2)->and($live['total'])->toBe('140.5000');

    // pg_dump reads from its own connection, so the data must be committed (the test database is rebuilt for the next test).
    DB::commit();

    $made = $this->postJson('/api/v1/backups')->assertCreated()->assertJsonPath('data.figures.total', '140.5000')->json('data');
    expect(array_column($made['files'], 'file'))->toBe(['database.sql.gz', 'uploads.tar.gz', 'oauth-keys.tar.gz']);
    $this->getJson('/api/v1/backups')->assertJsonPath('data.0.name', $made['name']);

    // The ledger moves on after the backup; the restore must still give the figures of the backup.
    DB::table('stock_entries')->insert(['type' => 'receipt', 'lot_id' => Lot::query()->value('id'), 'location_id' => Location::query()->value('id'), 'material_id' => Material::query()->value('id'), 'ownership' => 'own', 'quantity' => '5', 'entry_date' => '2026-12-14', 'source_type' => 'Test', 'source_id' => 1, 'created_at' => now()]);
    expect(Backups::figures()['entries'])->toBe(3);

    $result = $this->postJson("/api/v1/backups/{$made['name']}/verify")->assertOk()->assertJsonPath('data.ok', true)->json('data');
    expect(array_column($result['checks'], 'ok'))->each->toBeTrue()
        ->and(collect($result['checks'])->firstWhere('check', 'Ledger entries after test restore')['detail'])->toBe('2');

    // A file that changed since the backup is caught.
    file_put_contents("{$this->dir}/{$made['name']}/uploads.tar.gz", 'tampered');
    $this->postJson("/api/v1/backups/{$made['name']}/verify")->assertOk()->assertJsonPath('data.ok', false);
});

it('removes backups older than the retention setting', function (): void {
    $this->seed(DatabaseSeeder::class);
    foreach (['20200101-000000', '20200102-000000'] as $old) {
        mkdir("{$this->dir}/{$old}", 0700, true);
    }
    mkdir("{$this->dir}/notes", 0700);
    Settings::set(['backup_retention_days' => 14]);

    expect(Backups::prune())->toBe(2)->and(is_dir("{$this->dir}/notes"))->toBeTrue()->and(is_dir("{$this->dir}/20200101-000000"))->toBeFalse();
});
