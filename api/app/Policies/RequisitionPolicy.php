<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class RequisitionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('requisitions.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('requisitions.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('requisitions.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('requisitions.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('requisitions.delete');
    }
}
