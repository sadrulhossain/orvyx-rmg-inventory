<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class BuyerInvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('buyer_invoices.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('buyer_invoices.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('buyer_invoices.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('buyer_invoices.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('buyer_invoices.delete');
    }
}
