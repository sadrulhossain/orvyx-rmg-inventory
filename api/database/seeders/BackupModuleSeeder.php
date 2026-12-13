<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class BackupModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Access', 'sort' => 80, 'children' => [
                ['title' => 'Backups', 'permission' => 'backups.manage', 'path' => '/backups', 'icon' => 'save', 'sort' => 50],
            ]],
        ];
    }
}
