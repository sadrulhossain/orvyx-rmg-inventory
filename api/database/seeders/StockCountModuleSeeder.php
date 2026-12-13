<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entries. */
class StockCountModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Store', 'icon' => 'box', 'sort' => 30, 'children' => [
                ['title' => 'Stock counts', 'permission' => 'stock_counts.view', 'path' => '/stock-counts', 'icon' => 'clipboard', 'sort' => 70],
                ['title' => 'Availability', 'permission' => 'stock.view', 'path' => '/availability', 'icon' => 'layers', 'sort' => 80],
            ]],
        ];
    }
}
