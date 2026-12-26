<?php

namespace App\Policies;

use App\Models\OperatingExpense;
use App\Models\User;

class OperatingExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view operating expenses');
    }

    public function view(User $user, OperatingExpense $expense): bool
    {
        return $user->can('view operating expenses');
    }

    public function create(User $user): bool
    {
        return $user->can('create operating expenses');
    }

    public function update(User $user, OperatingExpense $expense): bool
    {
        return $user->can('edit operating expenses')
            && (int) $expense->created_by === (int) $user->getKey()
            && in_array($expense->status?->key, ['draft', 'pending'], true);
    }

    public function submit(User $user, OperatingExpense $expense): bool
    {
        return $user->can('create operating expenses')
            && (int) $expense->created_by === (int) $user->getKey()
            && $expense->status?->key === 'draft';
    }

    public function review(User $user, OperatingExpense $expense): bool
    {
        return $user->can('review operating expenses')
            && (int) $expense->created_by !== (int) $user->getKey()
            && $expense->status?->key === 'pending';
    }

    public function cancel(User $user, OperatingExpense $expense): bool
    {
        return $user->can('edit operating expenses')
            && (int) $expense->created_by === (int) $user->getKey()
            && in_array($expense->status?->key, ['draft', 'pending', 'approved'], true);
    }

    public function recordPayment(User $user, OperatingExpense $expense): bool
    {
        return $user->can('record operating expense payments')
            && $expense->status?->key === 'approved';
    }
}
