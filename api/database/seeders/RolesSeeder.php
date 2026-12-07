<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * The superadmin and system roles always exist. The other default roles are created on the first
 * install only: after that they belong to the client, who may edit or delete them.
 */
class RolesSeeder extends Seeder
{
    public function run(): void
    {
        $firstInstall = Role::query()->doesntExist();

        Role::findOrCreate(config('access.superadmin_role'), ModuleSeeder::GUARD);

        foreach (config('permissions.grants') as $name => $permissions) {
            if (! $firstInstall && ! in_array($name, config('permissions.system_roles'), true)) {
                continue;
            }

            $role = Role::findOrCreate($name, ModuleSeeder::GUARD);

            if ($role->wasRecentlyCreated) {
                // Permissions synced before this run; later ones are granted by PermissionCatalog::sync().
                $role->givePermissionTo(Permission::query()->where('guard_name', ModuleSeeder::GUARD)->whereIn('name', $permissions)->get());
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
