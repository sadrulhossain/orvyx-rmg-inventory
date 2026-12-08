<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class IssueModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Store', 'icon' => 'box', 'sort' => 30, 'children' => [
                ['title' => 'Issues', 'permission' => 'issues.view', 'path' => '/issues', 'icon' => 'truck', 'sort' => 40],
            ]],
        ];
    }
}
