<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class PaymentMethodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('payment_methods.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('payment_methods.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('payment_methods.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('payment_methods.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('payment_methods.delete');
    }
}
