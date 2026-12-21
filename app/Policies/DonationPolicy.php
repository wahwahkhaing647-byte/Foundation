<?php

namespace App\Policies;

use App\Models\Donation;
use App\Models\User;
use App\Support\AdminDashboardAccess;

class DonationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view payments')
            || (! AdminDashboardAccess::isStaffRole($user)
                && $user->can('view own donations'));
    }

    public function view(User $user, Donation $donation): bool
    {
        return $user->can('view payments')
            || (! AdminDashboardAccess::isStaffRole($user)
                && (int) $donation->user_id === (int) $user->id);
    }

    public function create(User $user): bool
    {
        return ! AdminDashboardAccess::isStaffRole($user)
            && $user->can('donate');
    }

    public function resubmit(User $user, Donation $donation): bool
    {
        return ! AdminDashboardAccess::isStaffRole($user)
            && (int) $donation->user_id === (int) $user->id
            && in_array($donation->status?->key, ['pending', 'rejected'], true)
            && $donation->latestPayment?->status?->key === 'rejected';
    }

    public function manage(User $user): bool
    {
        return $user->can('manage donations');
    }
}
