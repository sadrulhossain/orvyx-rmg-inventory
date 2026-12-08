<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class AdjustmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('adjustments.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('adjustments.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('adjustments.create');
    }
}
