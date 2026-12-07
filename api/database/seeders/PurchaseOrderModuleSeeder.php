<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class PurchaseOrderModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Purchasing', 'icon' => 'cart', 'sort' => 20, 'children' => [
                ['title' => 'Purchase orders', 'permission' => 'purchase_orders.view', 'path' => '/purchase-orders', 'icon' => 'file-text', 'sort' => 20],
            ]],
        ];
    }
}
