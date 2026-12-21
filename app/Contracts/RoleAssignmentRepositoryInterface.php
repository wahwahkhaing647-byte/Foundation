<?php

namespace App\Contracts;

use App\Models\Role;
use App\Models\RoleAssignmentChange;
use App\Models\RoleRequestApplication;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Collection;

interface RoleAssignmentRepositoryInterface
{
    public function transaction(Closure $callback): mixed;

    public function findWebRoleByName(string $name): ?Role;

    public function lockUser(int $userId): User;

    /**
     * @return Collection<int, Role>
     */
    public function lockAssignedRoles(User $user): Collection;

    public function hasPendingRoleApplication(User $user): bool;

    public function supersedePendingRoleAssignmentChanges(User $user): void;

    public function assignRole(User $user, Role $role): void;

    /**
     * @param  array<int, Role>  $roles
     */
    public function syncRoles(User $user, array $roles): void;

    public function createPendingRoleAssignmentChange(
        User $user,
        Role $targetRole,
        ?Role $previousRole,
        User $assignedBy,
        array $previousRoleIds = []
    ): RoleAssignmentChange;

    public function lockRoleAssignmentChange(int $changeId): RoleAssignmentChange;

    public function replaceApprovedStaffRole(
        RoleRequestApplication $application,
        User $reviewer
    ): void;

    public function removeRole(User $user, Role $role): void;
}
