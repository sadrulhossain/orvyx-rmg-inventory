<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class AdjustmentModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Store', 'icon' => 'box', 'sort' => 30, 'children' => [
                ['title' => 'Adjustments', 'permission' => 'adjustments.view', 'path' => '/adjustments', 'icon' => 'history', 'sort' => 60],
            ]],
        ];
    }
}
