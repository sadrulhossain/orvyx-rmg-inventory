<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class SupplierMaterialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('supplier_materials.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('supplier_materials.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('supplier_materials.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('supplier_materials.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('supplier_materials.delete');
    }
}
