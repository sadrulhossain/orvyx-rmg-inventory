<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('payments.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('payments.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('payments.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('payments.create');
    }
}
