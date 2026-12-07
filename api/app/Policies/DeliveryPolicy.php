<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class DeliveryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('deliveries.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('deliveries.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('deliveries.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('deliveries.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('deliveries.delete');
    }
}
