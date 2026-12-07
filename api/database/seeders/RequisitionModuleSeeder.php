<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class RequisitionModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Purchasing', 'icon' => 'cart', 'sort' => 20, 'children' => [
                ['title' => 'Requisitions', 'permission' => 'requisitions.view', 'path' => '/requisitions', 'icon' => 'clipboard', 'sort' => 10],
            ]],
        ];
    }
}
