<?php

namespace Database\Seeders;

/** The audit log menu entry. Default grants are in config/permissions.php. */
class AuditModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Access', 'sort' => 80, 'children' => [
                ['title' => 'Audit log', 'permission' => 'audit.view', 'path' => '/audit-log', 'icon' => 'history', 'sort' => 50],
            ]],
        ];
    }
}
