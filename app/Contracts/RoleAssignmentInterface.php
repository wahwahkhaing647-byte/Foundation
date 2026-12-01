<?php
namespace App\Contracts;

use App\Models\User;

interface RoleAssignmentInterface
{
    public function assignDefaultRole(User $user): void;
}
