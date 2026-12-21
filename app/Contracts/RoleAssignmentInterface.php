<?php

namespace App\Contracts;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\RoleAssignmentChange;
use App\Models\RoleRequestApplication;
use App\Models\User;

interface RoleAssignmentInterface
{
    public function assignDefaultRole(User $user): void;

    public function assignRole(
        User $user,
        Role $role,
        string $changeType = ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
        ?User $changedBy = null,
        ?string $reason = null
    ): void;

    /**
     * @param  array<int, Role>  $roles
     */
    public function syncRoles(
        User $user,
        array $roles,
        string $changeType = ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
        ?User $changedBy = null,
        ?string $reason = null
    ): void;

    public function requestRoleAssignmentChange(
        User $user,
        Role $targetRole,
        User $assignedBy
    ): ?RoleAssignmentChange;

    public function replaceRole(
        User $user,
        Role $role,
        string $changeType = ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
        ?User $changedBy = null,
        ?string $reason = null
    ): void;

    public function confirmRoleAssignmentChange(
        User $confirmingUser,
        RoleAssignmentChange $change
    ): bool;

    public function replaceRoleForApprovedApplication(
        RoleRequestApplication $application,
        User $reviewer,
        ?string $reason = null
    ): void;

    public function cleanupLegacyDuplicateRole(
        User $user,
        Role $roleToRemove,
        Role $roleToKeep,
        User $actor,
        string $reason
    ): void;
}
