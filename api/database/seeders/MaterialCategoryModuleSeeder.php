<?php

namespace Database\Seeders;

use App\Models\MaterialCategory;

/** Permissions are declared in config/permissions.php; this adds the menu entry and the starting records. */
class MaterialCategoryModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Master data', 'icon' => 'folder', 'sort' => 20, 'children' => [
                ['title' => 'Material categories', 'permission' => 'material_categories.view', 'path' => '/material-categories', 'icon' => 'folder', 'sort' => 50],
            ]],
        ];
    }

    public function run(): void
    {
        parent::run();

        if (MaterialCategory::query()->doesntExist()) {
            foreach (['Fabric' => 'fabric', 'Thread' => 'trims', 'Buttons and zippers' => 'trims', 'Labels and tags' => 'trims', 'Cartons and poly' => 'packing'] as $name => $division) {
                MaterialCategory::query()->create(['name' => $name, 'division' => $division]);
            }
        }
    }
}
