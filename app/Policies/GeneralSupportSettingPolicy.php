<?php

namespace App\Policies;

use App\Models\GeneralSupportSetting;
use App\Models\User;
use App\Support\AdminDashboardAccess;

class GeneralSupportSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return AdminDashboardAccess::isSuperAdmin($user);
    }

    public function update(User $user, GeneralSupportSetting $setting): bool
    {
        return AdminDashboardAccess::isSuperAdmin($user);
    }
}
