<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class OrderModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Merchandising', 'icon' => 'briefcase', 'sort' => 10, 'children' => [
                ['title' => 'Orders', 'permission' => 'orders.view', 'path' => '/orders', 'icon' => 'file-text', 'sort' => 10],
            ]],
        ];
    }
}
