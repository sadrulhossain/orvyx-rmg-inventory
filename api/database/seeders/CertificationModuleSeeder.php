<?php

namespace Database\Seeders;

use App\Models\Certification;

/** Permissions are declared in config/permissions.php; this adds the menu entry and the starting records. */
class CertificationModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Master data', 'icon' => 'folder', 'sort' => 20, 'children' => [
                ['title' => 'Certifications', 'permission' => 'certifications.view', 'path' => '/certifications', 'icon' => 'shield', 'sort' => 100],
            ]],
        ];
    }

    public function run(): void
    {
        parent::run();

        if (Certification::query()->doesntExist()) {
            foreach ((array) config('inventory.certifications') as $key => $name) {
                Certification::query()->create(['key' => $key, 'name' => $name]);
            }
        }
    }
}
