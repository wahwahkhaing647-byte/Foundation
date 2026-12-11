<?php
namespace App\Policies;

use App\Models\RoleRequestApplication;
use App\Models\User;
use App\Support\AdminDashboardAccess;

class RoleRequestApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('user')
        || AdminDashboardAccess::isSuperAdmin($user);
    }

    public function view(
        User $user,
        RoleRequestApplication $application
    ): bool {
        return (
            AdminDashboardAccess::isSuperAdmin($user)
            && $user->can('review role applications')
        ) || (int) $application->user_id === (int) $user->getKey();
    }

    public function create(User $user): bool
    {
        return $user->hasRole('user')
        && ! AdminDashboardAccess::isSuperAdmin($user);
    }

    /**
     * Authorize access to the Super Admin review list.
     */
    public function reviewAny(User $user): bool
    {
        return AdminDashboardAccess::isSuperAdmin($user)
        && $user->can('review role applications');
    }

    /**
     * Authorize reviewing an individual application.
     */
    public function review(
        User $user,
        RoleRequestApplication $application
    ): bool {
        return AdminDashboardAccess::isSuperAdmin($user)
        && $user->can('review role applications')
        && $application->exists;
    }
}
