<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class StyleModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Merchandising', 'icon' => 'briefcase', 'sort' => 10, 'children' => [
                ['title' => 'Styles', 'permission' => 'styles.view', 'path' => '/styles', 'icon' => 'tag', 'sort' => 20],
            ]],
        ];
    }
}
