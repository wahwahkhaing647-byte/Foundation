<?php

namespace App\Repositories;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class NotificationRecipientRepository
{
    public function usersWithPermission(string $permission): Collection
    {
        if (! Permission::query()
            ->where('name', $permission)
            ->where('guard_name', 'web')
            ->exists()) {
            return new Collection();
        }

        return User::query()
            ->permission($permission)
            ->whereHas('roles', static fn ($query) => $query->where('guard_name', 'web'))
            ->with('roles.permissions')
            ->distinct()
            ->get();
    }
}
