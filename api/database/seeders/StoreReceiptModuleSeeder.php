<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class StoreReceiptModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Store', 'icon' => 'box', 'sort' => 30, 'children' => [
                ['title' => 'Finished goods and scrap', 'permission' => 'store_receipts.view', 'path' => '/store-receipts', 'icon' => 'receipt', 'sort' => 50],
            ]],
        ];
    }
}
