<?php
namespace App\Policies;

use App\Contracts\DonationInterface;
use App\Models\Donation;
use App\Models\User;

class DonationPolicy
{
    public function __construct(private readonly DonationInterface $donations)
    {
    }

    public function viewAny(User $user): bool
    {
        return $user->can('view donations')
            || $user->can('view own donations')
            || $user->can('manage donations');
    }

    public function view(User $user, Donation $donation): bool
    {
        return $user->can('view donations')
            || $user->can('manage donations')
            || (int) $donation->user_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('donate');
    }

    public function resubmit(User $user, Donation $donation): bool
    {
        return (int) $donation->user_id === (int) $user->id
            && (int) $donation->status_id === $this->donations->statusId('rejected');
    }

    public function manage(User $user): bool
    {
        return $user->can('manage donations');
    }
}
