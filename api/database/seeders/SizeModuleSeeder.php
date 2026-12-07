<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class SizeModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Master data', 'icon' => 'folder', 'sort' => 20, 'children' => [
                ['title' => 'Sizes', 'permission' => 'sizes.view', 'path' => '/sizes', 'icon' => 'tag', 'sort' => 70],
            ]],
        ];
    }
}
