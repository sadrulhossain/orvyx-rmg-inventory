<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class PurchaseOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('purchase_orders.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('purchase_orders.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('purchase_orders.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('purchase_orders.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('purchase_orders.delete');
    }
}
