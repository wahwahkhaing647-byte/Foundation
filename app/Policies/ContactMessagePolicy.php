<?php

namespace App\Policies;

use App\Models\ContactMessage;
use App\Models\User;

class ContactMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view contact messages');
    }

    public function view(User $user, ContactMessage $contactMessage): bool
    {
        return $user->can('view contact messages');
    }

    public function update(User $user, ContactMessage $contactMessage): bool
    {
        return $user->can('manage contact messages');
    }
}
