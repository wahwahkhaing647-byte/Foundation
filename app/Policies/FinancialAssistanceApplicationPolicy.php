<?php

namespace App\Policies;

use App\Models\FinancialAssistanceApplication;
use App\Models\User;

class FinancialAssistanceApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view own assistance applications')
            || $user->can('submit assistance applications')
            || $user->can('review assistance applications');
    }

    public function view(User $user, FinancialAssistanceApplication $application): bool
    {
        return (int) $application->user_id === (int) $user->getKey()
            || $user->can('review assistance applications');
    }

    public function update(User $user, FinancialAssistanceApplication $application): bool
    {
        return (int) $application->user_id === (int) $user->getKey()
            && $application->status?->key === 'pending';
    }

    public function create(User $user): bool
    {
        return $user->can('submit assistance applications');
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
