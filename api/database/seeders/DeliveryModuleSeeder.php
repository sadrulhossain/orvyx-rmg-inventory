<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class DeliveryModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Purchasing', 'icon' => 'cart', 'sort' => 20, 'children' => [
                ['title' => 'Check-in', 'permission' => 'deliveries.view', 'path' => '/deliveries', 'icon' => 'truck', 'sort' => 30],
            ]],
        ];
    }
}
