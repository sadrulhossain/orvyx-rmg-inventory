<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class LotPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('lots.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('lots.view');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('lots.update');
    }
}
