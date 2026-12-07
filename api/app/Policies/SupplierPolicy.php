<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('suppliers.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('suppliers.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('suppliers.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('suppliers.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('suppliers.delete');
    }
}
