<?php

namespace App\Policies;

use App\Models\FinancialAssistanceApplication;
use App\Models\User;
use App\Support\AdminDashboardAccess;

class FinancialAssistanceApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('review assistance applications')
            || $user->can('view assistance applications')
            || (! AdminDashboardAccess::isStaffRole($user)
                && ($user->can('view own assistance applications')
                    || $user->can('submit assistance applications')));
    }

    public function viewAll(User $user): bool
    {
        return $user->can('view assistance applications')
            || $user->can('review assistance applications');
    }

    public function view(User $user, FinancialAssistanceApplication $application): bool
    {
        return $user->can('review assistance applications')
            || $user->can('view assistance applications')
            || (
                ! AdminDashboardAccess::isStaffRole($user)
                && (int) $application->user_id === (int) $user->getKey()
            );
    }

    public function update(User $user, FinancialAssistanceApplication $application): bool
    {
        return ! AdminDashboardAccess::isStaffRole($user)
            && (int) $application->user_id === (int) $user->getKey()
            && $application->status?->key === 'pending';
    }

    public function create(User $user): bool
    {
        return ! AdminDashboardAccess::isStaffRole($user)
            && $user->can('submit assistance applications');
    }

    public function reviewAny(User $user): bool
    {
        return $user->can('review assistance applications');
    }

    public function review(User $user, FinancialAssistanceApplication $application): bool
    {
        return $application->exists
            && $user->can('review assistance applications');
    }
}
