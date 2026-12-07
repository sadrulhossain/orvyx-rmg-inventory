<?php

namespace Database\Seeders;

use App\Models\Unit;

/** Permissions are declared in config/permissions.php; this adds the menu entry and the starting records. */
class UnitModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Master data', 'icon' => 'folder', 'sort' => 20, 'children' => [
                ['title' => 'Units', 'permission' => 'units.view', 'path' => '/units', 'icon' => 'info', 'sort' => 80],
            ]],
        ];
    }

    public function run(): void
    {
        parent::run();

        // Only into an empty table, so a unit the factory deleted never comes back.
        if (Unit::query()->doesntExist()) {
            foreach (['pcs' => 'Piece', 'doz' => 'Dozen', 'grs' => 'Gross', 'set' => 'Set', 'm' => 'Metre', 'yd' => 'Yard', 'kg' => 'Kilogram', 'g' => 'Gram', 'cone' => 'Cone', 'roll' => 'Roll'] as $code => $name) {
                Unit::query()->create(['code' => $code, 'name' => $name]);
            }
        }
    }
}
