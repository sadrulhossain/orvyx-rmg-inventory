<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class LocationModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Store', 'icon' => 'box', 'sort' => 30, 'children' => [
                ['title' => 'Locations', 'permission' => 'locations.view', 'path' => '/locations', 'icon' => 'map-pin', 'sort' => 20],
            ]],
        ];
    }
}
