<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class StoreReceiptPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('store_receipts.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('store_receipts.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('store_receipts.create');
    }
}
