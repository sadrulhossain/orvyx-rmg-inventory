<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class IssueRequestModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Store', 'icon' => 'box', 'sort' => 30, 'children' => [
                ['title' => 'Issue requests', 'permission' => 'issue_requests.view', 'path' => '/issue-requests', 'icon' => 'clipboard', 'sort' => 30],
            ]],
        ];
    }
}
