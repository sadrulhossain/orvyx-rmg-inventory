<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class LotModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Store', 'icon' => 'box', 'sort' => 30, 'children' => [
                ['title' => 'Lots', 'permission' => 'lots.view', 'path' => '/lots', 'icon' => 'box', 'sort' => 10],
            ]],
        ];
    }
}
