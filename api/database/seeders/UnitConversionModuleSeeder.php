<?php

namespace Database\Seeders;

use App\Models\Unit;
use App\Models\UnitConversion;

/** Permissions are declared in config/permissions.php; this adds the menu entry and the starting records. */
class UnitConversionModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Master data', 'icon' => 'folder', 'sort' => 20, 'children' => [
                ['title' => 'Unit conversions', 'permission' => 'unit_conversions.view', 'path' => '/unit-conversions', 'icon' => 'history', 'sort' => 90],
            ]],
        ];
    }

    public function run(): void
    {
        parent::run();

        if (UnitConversion::query()->exists()) {
            return;
        }

        $units = Unit::query()->pluck('id', 'code');

        foreach ([['doz', 'pcs', '12'], ['grs', 'pcs', '144'], ['yd', 'm', '0.9144'], ['kg', 'g', '1000']] as [$from, $to, $factor]) {
            if (isset($units[$from], $units[$to])) {
                UnitConversion::query()->create(['from_unit_id' => $units[$from], 'to_unit_id' => $units[$to], 'factor' => $factor]);
            }
        }
    }
}
