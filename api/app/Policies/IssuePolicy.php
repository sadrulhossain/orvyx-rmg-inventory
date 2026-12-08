<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class IssuePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('issues.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('issues.view');
    }
}
