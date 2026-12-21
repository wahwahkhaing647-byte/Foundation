<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface NotificationRecipientInterface
{
    /**
     * @return Collection<int, User>
     */
    public function usersWithPermission(string $permission): Collection;
}
