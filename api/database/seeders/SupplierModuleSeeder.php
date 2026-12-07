<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class SupplierModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Master data', 'icon' => 'folder', 'sort' => 20, 'children' => [
                ['title' => 'Suppliers', 'permission' => 'suppliers.view', 'path' => '/suppliers', 'icon' => 'briefcase', 'sort' => 20],
            ]],
        ];
    }
}
