<?php
namespace App\Services;

use App\Contracts\RoleAssignmentInterface;
use App\Models\User;
use RuntimeException;

class RoleAssignmentService implements RoleAssignmentInterface
{
    public function assignDefaultRole(User $user): void
    {
        $roleName = config('foundation.roles.default');

        if (! is_string($roleName) || trim($roleName) === '') {
            throw new RuntimeException(
                'Default registration role is not configured.'
            );
        }

        $user->assignRole($roleName);
    }
}
