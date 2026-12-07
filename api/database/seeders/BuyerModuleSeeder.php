<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class BuyerModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Master data', 'icon' => 'folder', 'sort' => 20, 'children' => [
                ['title' => 'Buyers', 'permission' => 'buyers.view', 'path' => '/buyers', 'icon' => 'globe', 'sort' => 40],
            ]],
        ];
    }
}
