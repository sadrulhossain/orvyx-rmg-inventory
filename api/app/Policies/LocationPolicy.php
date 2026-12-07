<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class LocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('locations.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('locations.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('locations.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('locations.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('locations.delete');
    }
}
