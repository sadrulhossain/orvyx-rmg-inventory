<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class ColourModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Master data', 'icon' => 'folder', 'sort' => 20, 'children' => [
                ['title' => 'Colours', 'permission' => 'colours.view', 'path' => '/colours', 'icon' => 'image', 'sort' => 60],
            ]],
        ];
    }
}
