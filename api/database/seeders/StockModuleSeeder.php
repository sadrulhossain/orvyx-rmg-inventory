<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class StockModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Store', 'icon' => 'box', 'sort' => 30, 'children' => [
                ['title' => 'Stock', 'permission' => 'stock.view', 'path' => '/stock', 'icon' => 'layers', 'sort' => 1],
            ]],
        ];
    }
}
