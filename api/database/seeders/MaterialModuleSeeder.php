<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class MaterialModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Master data', 'icon' => 'folder', 'sort' => 20, 'children' => [
                ['title' => 'Materials', 'permission' => 'materials.view', 'path' => '/materials', 'icon' => 'layers', 'sort' => 10],
            ]],
        ];
    }
}
