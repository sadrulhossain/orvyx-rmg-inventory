<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class IssueRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('issue_requests.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('issue_requests.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('issue_requests.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('issue_requests.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('issue_requests.delete');
    }
}
