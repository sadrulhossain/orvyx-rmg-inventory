<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class ReportModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Store', 'icon' => 'box', 'sort' => 30, 'children' => [
                ['title' => 'Reports', 'permission' => 'reports.view', 'path' => '/reports', 'icon' => 'file-text', 'sort' => 70],
            ]],
        ];
    }
}
