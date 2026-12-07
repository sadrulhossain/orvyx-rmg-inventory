<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class SupplierMaterialModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Master data', 'icon' => 'folder', 'sort' => 20, 'children' => [
                ['title' => 'Supplier catalogue', 'permission' => 'supplier_materials.view', 'path' => '/supplier-materials', 'icon' => 'list', 'sort' => 30],
            ]],
        ];
    }
}
