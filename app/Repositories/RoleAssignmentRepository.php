<?php

namespace App\Repositories;

use App\Contracts\RoleAssignmentRepositoryInterface;
use App\Models\Role;
use App\Models\RoleAssignmentChange;
use App\Models\RoleRequestApplication;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoleAssignmentRepository implements RoleAssignmentRepositoryInterface
{
    public function transaction(Closure $callback): mixed
    {
        return DB::transaction($callback);
    }

    public function findWebRoleByName(string $name): ?Role
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->where('name', $name)
            ->first();
    }

    public function lockUser(int $userId): User
    {
        return User::query()->lockForUpdate()->findOrFail($userId);
    }

    public function lockAssignedRoles(User $user): Collection
    {
        return $user->roles()
            ->orderBy('roles.id')
            ->lockForUpdate()
            ->get();
    }

    public function hasPendingRoleApplication(User $user): bool
    {
        return $user->roleApplications()
            ->whereHas('status', fn ($status) => $status->where('key', 'pending'))
            ->lockForUpdate()
            ->exists();
    }

    public function supersedePendingRoleAssignmentChanges(User $user): void
    {
        RoleAssignmentChange::query()
            ->where('user_id', $user->getKey())
            ->where('status', RoleAssignmentChange::STATUS_PENDING)
            ->update(['status' => RoleAssignmentChange::STATUS_SUPERSEDED]);
    }

    public function assignRole(User $user, Role $role): void
    {
        $this->transaction(function () use ($user, $role): void {
            $lockedUser = $this->lockUser((int) $user->getKey());
            $isStaffRole = in_array(
                $role->name,
                config('foundation.roles.approval_required', []),
                true
            );

            if ($isStaffRole && $this->hasPendingRoleApplication($lockedUser)) {
                throw ValidationException::withMessages([
                    'roles' => 'Direct staff-role assignment is blocked while this user has a pending role application.',
                ]);
            }

            if ($isStaffRole) {
                $lockedUser->syncRoles([$role]);

                return;
            }

            $lockedUser->assignRole($role);
        });
    }

    /**
     * @param  array<int, Role>  $roles
     */
    public function syncRoles(User $user, array $roles): void
    {
        $this->transaction(function () use ($user, $roles): void {
            $lockedUser = $this->lockUser((int) $user->getKey());

            foreach ($roles as $role) {
                if (
                    $role instanceof Role
                    && in_array(
                        $role->name,
                        config('foundation.roles.approval_required', []),
                        true
                    )
                    && $this->hasPendingRoleApplication($lockedUser)
                ) {
                    throw ValidationException::withMessages([
                        'roles' => 'Direct staff-role assignment is blocked while this user has a pending role application.',
                    ]);
                }
            }

            $lockedUser->syncRoles($roles);
        });
    }

    public function createPendingRoleAssignmentChange(
        User $user,
        Role $targetRole,
        ?Role $previousRole,
        User $assignedBy,
        array $previousRoleIds = []
    ): RoleAssignmentChange {
        return $this->transaction(function () use (
            $user,
            $targetRole,
            $previousRole,
            $assignedBy,
            $previousRoleIds
        ): RoleAssignmentChange {
            $lockedUser = $this->lockUser((int) $user->getKey());

            if ($this->hasPendingRoleApplication($lockedUser)) {
                throw ValidationException::withMessages([
                    'role_change' => 'A role assignment change cannot be created while a role application is pending.',
                ]);
            }

            $currentRoleIds = $this->lockAssignedRoles($lockedUser)
                ->modelKeys();
            $currentRoleIds = collect($currentRoleIds)
                ->map(static fn ($roleId): int => (int) $roleId)
                ->sort()
                ->values()
                ->all();
            $snapshotRoleIds = $previousRoleIds === []
                ? $currentRoleIds
                : collect($previousRoleIds)
                    ->map(static fn ($roleId): int => (int) $roleId)
                    ->sort()
                    ->values()
                    ->all();

            if ($snapshotRoleIds !== $currentRoleIds) {
                throw ValidationException::withMessages([
                    'role_change' => 'The existing roles changed before this assignment could be created.',
                ]);
            }

            if (! in_array($targetRole->name, config('foundation.roles.approval_required', []), true)) {
                throw ValidationException::withMessages([
                    'role_change' => 'The target role is not a direct staff role.',
                ]);
            }

            $this->supersedePendingRoleAssignmentChanges($lockedUser);

            return RoleAssignmentChange::query()->create([
                'user_id' => $lockedUser->getKey(),
                'assigned_by' => $assignedBy->getKey(),
                'previous_role_id' => $previousRole?->getKey(),
                'previous_role_ids' => $snapshotRoleIds,
                'target_role_id' => $targetRole->getKey(),
                'status' => RoleAssignmentChange::STATUS_PENDING,
            ]);
        });
    }

    public function lockRoleAssignmentChange(int $changeId): RoleAssignmentChange
    {
        return RoleAssignmentChange::query()
            ->lockForUpdate()
            ->findOrFail($changeId);
    }

    public function replaceApprovedStaffRole(
        RoleRequestApplication $application,
        User $reviewer
    ): void {
        $this->transaction(function () use ($application, $reviewer): void {
            $applicationId = (int) $application->getKey();
            $applicationUserId = (int) RoleRequestApplication::query()
                ->whereKey($applicationId)
                ->value('user_id');
            $lockedUser = $this->lockUser($applicationUserId);
            $lockedApplication = RoleRequestApplication::query()
                ->with(['requestedRole', 'status'])
                ->lockForUpdate()
                ->findOrFail($applicationId);
            $role = $lockedApplication->requestedRole;

            if (
                ! $lockedApplication->exists
                || $lockedApplication->status?->key !== 'approved'
                || ! $lockedUser instanceof User
                || ! $role instanceof Role
                || (int) $lockedApplication->user_id !== (int) $lockedUser->getKey()
                || (int) $lockedApplication->reviewed_by !== (int) $reviewer->getKey()
                || $lockedApplication->previous_roles === null
                || ! in_array(
                    $role->name,
                    config('foundation.roles.approval_required', []),
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'application' => 'A reviewed and approved staff role application is required for this role change.',
                ]);
            }

            $currentRoleIds = $this->lockAssignedRoles($lockedUser)
                ->modelKeys();
            $currentRoleIds = collect($currentRoleIds)
                ->map(static fn ($roleId): int => (int) $roleId)
                ->sort()
                ->values()
                ->all();
            $snapshotRoleIds = collect($lockedApplication->previous_roles)
                ->pluck('id')
                ->map(static fn ($roleId): int => (int) $roleId)
                ->sort()
                ->values()
                ->all();

            if ($snapshotRoleIds !== $currentRoleIds) {
                throw ValidationException::withMessages([
                    'application' => 'The applicant roles changed after this application was reviewed.',
                ]);
            }

            $lockedUser->syncRoles([$role]);
        });
    }

    public function removeRole(User $user, Role $role): void
    {
        $user->removeRole($role);
    }
}
