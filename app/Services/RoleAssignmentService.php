<?php

namespace App\Services;

use App\Contracts\RoleAssignmentInterface;
use App\Contracts\RoleAssignmentRepositoryInterface;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\RoleAssignmentChange;
use App\Models\RoleRequestApplication;
use App\Models\User;
use App\Notifications\AssistanceAdminApprovedNotification;
use App\Notifications\FundManagerApprovedNotification;
use App\Notifications\RoleAssignmentUpdatedNotification;
use App\Repositories\UserRepository;
use App\Support\AdminDashboardAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class RoleAssignmentService implements RoleAssignmentInterface
{
    public function __construct(
        private readonly ActivityLogService $activityLogs,
        private readonly RoleAssignmentRepositoryInterface $roleAssignments,
        private readonly UserRepository $users,
        private readonly NotificationRecipientService $notificationRecipients
    ) {}

    public function assignDefaultRole(User $user): void
    {
        $roleName = config('foundation.roles.default');

        if (! is_string($roleName) || trim($roleName) === '') {
            throw new RuntimeException(
                'Default registration role is not configured.'
            );
        }

        $role = $this->roleAssignments->findWebRoleByName($roleName);

        if (! $role) {
            throw new RuntimeException(
                "Default registration role [{$roleName}] does not exist."
            );
        }

        $this->assignRole(
            $user,
            $role,
            ActivityLog::ROLE_CHANGE_INITIAL_ASSIGNMENT
        );
    }

    public function assignRole(
        User $user,
        Role $role,
        string $changeType = ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
        ?User $changedBy = null,
        ?string $reason = null
    ): void {
        $this->validateRoleChange($role, $changeType, $changedBy);

        if (
            $changeType === ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT
            && $this->isApprovalRequiredRole($role)
        ) {
            $this->syncRoles($user, [$role], $changeType, $changedBy, $reason);

            return;
        }

        $assignedRole = $this->roleAssignments->transaction(function () use ($user, $role, $changeType, $changedBy, $reason): ?Role {
            $lockedUser = $this->roleAssignments->lockUser((int) $user->getKey());
            $this->ensureNoPendingRoleApplication($lockedUser, $changeType, $role);

            $this->roleAssignments->supersedePendingRoleAssignmentChanges($lockedUser);

            $currentRoles = $this->roleAssignments->lockAssignedRoles($lockedUser);

            if (
                $changeType === ActivityLog::ROLE_CHANGE_INITIAL_ASSIGNMENT
                && $currentRoles->isNotEmpty()
            ) {
                throw ValidationException::withMessages([
                    'roles' => 'The initial role can only be assigned to an account without an active role.',
                ]);
            }

            if ($currentRoles->contains(fn (Role $currentRole): bool => $currentRole->is($role))) {
                return null;
            }

            $this->assertNoConflictingRoles([...$currentRoles, $role]);

            if (
                $changeType === ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT
                && $this->isApprovalRequiredRole($role)
            ) {
                $this->roleAssignments->syncRoles($lockedUser, [$role]);

                if ($currentRoles->count() === 1) {
                    $this->activityLogs->recordRoleChange(
                        $lockedUser,
                        $currentRoles->first(),
                        $role,
                        $changeType,
                        $reason,
                        $changedBy ?? auth()->user()
                    );
                } else {
                    foreach ($currentRoles as $currentRole) {
                        $this->activityLogs->recordRoleRemoval(
                            $lockedUser,
                            $currentRole,
                            $changeType,
                            $reason,
                            $changedBy ?? auth()->user()
                        );
                    }

                    $this->activityLogs->recordRoleChange(
                        $lockedUser,
                        null,
                        $role,
                        $changeType,
                        $reason,
                        $changedBy ?? auth()->user()
                    );
                }
            } else {
                $this->roleAssignments->assignRole($lockedUser, $role);
                $this->activityLogs->recordRoleChange(
                    $lockedUser,
                    null,
                    $role,
                    $changeType,
                    $reason,
                    $changeType === ActivityLog::ROLE_CHANGE_INITIAL_ASSIGNMENT
                        ? null
                        : ($changedBy ?? auth()->user())
                );
            }

            return $role;
        });

        if ($changeType === ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT && $assignedRole !== null) {
            $this->notifyRoleAssignmentChange($user, [$assignedRole], [], $assignedRole);
        }
    }

    public function syncRoles(
        User $user,
        array $roles,
        string $changeType = ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
        ?User $changedBy = null,
        ?string $reason = null
    ): void {
        if ($changeType === ActivityLog::ROLE_CHANGE_APPROVAL) {
            throw new AuthorizationException(
                'Approved role applications must use the application approval workflow.'
            );
        }

        $this->synchronizeRoles($user, $roles, $changeType, $changedBy, $reason, false);
    }

    public function requestRoleAssignmentChange(
        User $user,
        Role $targetRole,
        User $assignedBy
    ): ?RoleAssignmentChange {
        if (! AdminDashboardAccess::isSuperAdmin($assignedBy)) {
            throw new AuthorizationException('Only a Super Admin can request a role assignment change.');
        }

        if ($targetRole->guard_name !== 'web') {
            throw new InvalidArgumentException('Only web-guard roles can be assigned to accounts.');
        }

        $change = $this->roleAssignments->transaction(function () use (
            $user,
            $targetRole,
            $assignedBy
        ): ?RoleAssignmentChange {
            $lockedUser = $this->roleAssignments->lockUser((int) $user->getKey());
            $currentRoles = $this->roleAssignments->lockAssignedRoles($lockedUser);
            $currentRoleIds = collect($currentRoles->modelKeys())
                ->map(static fn ($roleId): int => (int) $roleId)
                ->sort()
                ->values()
                ->all();

            if (
                $currentRoleIds === [(int) $targetRole->getKey()]
            ) {
                return null;
            }

            $this->ensureNoPendingRoleApplication(
                $lockedUser,
                ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
                $targetRole
            );
            $this->assertNoConflictingRoles([$targetRole]);

            $change = $this->roleAssignments->createPendingRoleAssignmentChange(
                $lockedUser,
                $targetRole,
                $currentRoles->first(),
                $assignedBy,
                $currentRoleIds
            );

            return $change;
        });

        if ($change === null) {
            return null;
        }

        $this->notificationRecipients->notifyAfterCommit(
            $user,
            new RoleAssignmentUpdatedNotification(
                'A Super Admin requested a role change to '.Str::headline($targetRole->name)
                    .'. Confirm it to replace your current role.',
                (int) $change->getKey()
            )
        );

        return $change;
    }

    private function synchronizeRoles(
        User $user,
        array $roles,
        string $changeType,
        ?User $changedBy,
        ?string $reason,
        bool $approvedApplication,
        ?RoleRequestApplication $application = null
    ): void {
        if ($roles === []) {
            throw ValidationException::withMessages([
                'roles' => 'At least one role must be assigned to each account.',
            ]);
        }

        if (
            $changeType === ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT
            && count($roles) > 1
        ) {
            throw ValidationException::withMessages([
                'roles' => 'Only one role can be directly assigned at a time.',
            ]);
        }

        foreach ($roles as $role) {
            if (! $role instanceof Role) {
                throw new InvalidArgumentException('Role assignments must contain role models.');
            }

            $this->validateRoleChange($role, $changeType, $changedBy, $approvedApplication);
        }

        $changes = $this->roleAssignments->transaction(function () use (
            $user,
            $roles,
            $changeType,
            $changedBy,
            $reason,
            $approvedApplication,
            $application
        ): array {
            $lockedUser = $this->roleAssignments->lockUser((int) $user->getKey());
            $currentRoles = $this->roleAssignments->lockAssignedRoles($lockedUser);
            $targetRoles = collect($roles)->keyBy(fn (Role $role): int => (int) $role->getKey());
            $this->ensureNoPendingRoleApplication(
                $lockedUser,
                $changeType,
                $targetRoles->values()->all()
            );

            $this->roleAssignments->supersedePendingRoleAssignmentChanges($lockedUser);

            $currentById = $currentRoles->keyBy(fn (Role $role): int => (int) $role->getKey());

            if (
                $changeType === ActivityLog::ROLE_CHANGE_INITIAL_ASSIGNMENT
                && ($currentRoles->isNotEmpty() || $targetRoles->count() !== 1)
            ) {
                throw ValidationException::withMessages([
                    'roles' => 'Initial assignment must give an unassigned account only its default role.',
                ]);
            }

            $this->assertNoConflictingRoles($targetRoles->values()->all());

            if ($currentById->keys()->sort()->values()->all() === $targetRoles->keys()->sort()->values()->all()) {
                return ['added' => [], 'removed' => [], 'activeRole' => null];
            }

            $removedRoles = $currentById->filter(
                fn (Role $role, int $roleId): bool => ! $targetRoles->has($roleId)
            );
            $addedRoles = $targetRoles->filter(
                fn (Role $role, int $roleId): bool => ! $currentById->has($roleId)
            );

            if ($approvedApplication && $application instanceof RoleRequestApplication) {
                $this->roleAssignments->replaceApprovedStaffRole(
                    $application,
                    $changedBy ?? auth()->user()
                );
            } else {
                $this->roleAssignments->syncRoles($lockedUser, $targetRoles->values()->all());
            }

            if ($currentById->count() === 1 && $targetRoles->count() === 1) {
                $this->activityLogs->recordRoleChange(
                    $lockedUser,
                    $currentById->first(),
                    $targetRoles->first(),
                    $changeType,
                    $reason,
                    $changedBy ?? auth()->user()
                );

            } else {
                foreach ($removedRoles as $removedRole) {
                    $this->activityLogs->recordRoleRemoval(
                        $lockedUser,
                        $removedRole,
                        $changeType,
                        $reason,
                        $changedBy ?? auth()->user()
                    );
                }

                foreach ($addedRoles as $addedRole) {
                    $this->activityLogs->recordRoleChange(
                        $lockedUser,
                        null,
                        $addedRole,
                        $changeType,
                        $reason,
                        $changedBy ?? auth()->user()
                    );
                }
            }

            return [
                'added' => $addedRoles->values()->all(),
                'removed' => $removedRoles->values()->all(),
                'activeRole' => $addedRoles->first() ?? $targetRoles->first(),
            ];
        });

        if (
            $changeType === ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT
            && ($changes['added'] !== [] || $changes['removed'] !== [])
        ) {
            $this->notifyRoleAssignmentChange(
                $user,
                $changes['added'],
                $changes['removed'],
                $changes['activeRole']
            );
        }
    }

    public function replaceRoleForApprovedApplication(
        RoleRequestApplication $application,
        User $reviewer,
        ?string $reason = null
    ): void {
        $application->loadMissing(['user', 'requestedRole', 'status']);
        $user = $application->user;
        $role = $application->requestedRole;

        if (
            ! $application->exists
            || $application->status?->key !== 'approved'
            || ! $user instanceof User
            || ! $role instanceof Role
            || (int) $application->user_id !== (int) $user->getKey()
            || (int) $application->reviewed_by !== (int) $reviewer->getKey()
            || $application->previous_roles === null
            || ! $this->isApprovalRequiredRole($role)
        ) {
            throw ValidationException::withMessages([
                'application' => 'A reviewed and approved staff role application is required for this role change.',
            ]);
        }

        $this->synchronizeRoles(
            $user,
            [$role],
            ActivityLog::ROLE_CHANGE_APPROVAL,
            $reviewer,
            $reason,
            true,
            $application
        );
    }

    public function replaceRole(
        User $user,
        Role $role,
        string $changeType = ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
        ?User $changedBy = null,
        ?string $reason = null
    ): void {
        $this->syncRoles($user, [$role], $changeType, $changedBy, $reason);
    }

    public function confirmRoleAssignmentChange(
        User $confirmingUser,
        RoleAssignmentChange $change
    ): bool {
        return $this->roleAssignments->transaction(function () use ($confirmingUser, $change): bool {
            $lockedUser = $this->roleAssignments->lockUser(
                (int) $confirmingUser->getKey()
            );
            $lockedChange = $this->roleAssignments->lockRoleAssignmentChange(
                (int) $change->getKey()
            );

            if ((int) $lockedChange->user_id !== (int) $lockedUser->getKey()) {
                throw new AuthorizationException(
                    'Only the target user can confirm this role assignment change.'
                );
            }

            if ($lockedChange->status === RoleAssignmentChange::STATUS_CONFIRMED) {
                return false;
            }

            if ($lockedChange->status !== RoleAssignmentChange::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'role_change' => 'This role assignment change is no longer pending.',
                ]);
            }

            $targetRole = Role::query()->lockForUpdate()->find(
                (int) $lockedChange->target_role_id
            );

            if (! $targetRole instanceof Role) {
                throw ValidationException::withMessages([
                    'role_change' => 'The target role no longer exists.',
                ]);
            }

            if ($targetRole->guard_name !== 'web') {
                throw ValidationException::withMessages([
                    'role_change' => 'The target role is not available for web accounts.',
                ]);
            }

            $this->ensureNoPendingRoleApplication(
                $lockedUser,
                ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
                $targetRole
            );

            $currentRoles = $this->roleAssignments->lockAssignedRoles($lockedUser);
            $previousRole = $lockedChange->previous_role_id
                ? $currentRoles->firstWhere('id', (int) $lockedChange->previous_role_id)
                : null;

            $snapshotRoleIds = collect($lockedChange->previous_role_ids ?? [])
                ->map(static fn ($roleId): int => (int) $roleId)
                ->sort()
                ->values()
                ->all();
            $currentRoleIds = collect($currentRoles->modelKeys())
                ->map(static fn ($roleId): int => (int) $roleId)
                ->sort()
                ->values()
                ->all();

            if ($snapshotRoleIds !== $currentRoleIds) {
                throw ValidationException::withMessages([
                    'role_change' => 'The existing role changed before this assignment could be confirmed.',
                ]);
            }

            $this->assertNoConflictingRoles([$targetRole]);

            $lockedUser->syncRoles([$targetRole]);
            $lockedChange->update([
                'status' => RoleAssignmentChange::STATUS_CONFIRMED,
                'confirmed_at' => now(),
            ]);
            $this->roleAssignments->supersedePendingRoleAssignmentChanges($lockedUser);

            $this->activityLogs->recordRoleChange(
                $lockedUser,
                $previousRole,
                $targetRole,
                ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
                null,
                $confirmingUser
            );

            return true;
        });
    }

    /**
     * @param  array<int, Role>  $addedRoles
     * @param  array<int, Role>  $removedRoles
     */
    private function notifyRoleAssignmentChange(
        User $user,
        array $addedRoles,
        array $removedRoles,
        Role $activeRole
    ): void {
        if (count($addedRoles) === 1 && $addedRoles[0]->is($activeRole)) {
            $notification = match ($activeRole->name) {
                'assistance-admin' => new AssistanceAdminApprovedNotification(
                    directAssignment: true
                ),
                'fund-manager' => new FundManagerApprovedNotification(
                    directAssignment: true
                ),
                default => null,
            };

            if ($notification !== null) {
                $this->notificationRecipients->notifyAfterCommit($user, $notification);

                return;
            }
        }

        $changes = [];

        if ($addedRoles !== []) {
            $changes[] = 'Added: '.collect($addedRoles)
                ->map(fn (Role $role): string => Str::headline($role->name))
                ->join(', ').'.';
        }

        if ($removedRoles !== []) {
            $changes[] = 'Removed: '.collect($removedRoles)
                ->map(fn (Role $role): string => Str::headline($role->name))
                ->join(', ').'.';
        }

        $this->notificationRecipients->notifyAfterCommit(
            $user,
            new RoleAssignmentUpdatedNotification(
                'A Super Admin updated your role assignments. '.implode(' ', $changes)
            )
        );
    }

    private function validateRoleChange(
        Role $role,
        string $changeType,
        ?User $changedBy,
        bool $approvedApplication = false
    ): ?User
    {
        if ($role->guard_name !== 'web') {
            throw new InvalidArgumentException('Only web-guard roles can be assigned to accounts.');
        }

        if (! in_array($changeType, [
            ActivityLog::ROLE_CHANGE_INITIAL_ASSIGNMENT,
            ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            ActivityLog::ROLE_CHANGE_APPROVAL,
        ], true)) {
            throw new InvalidArgumentException('Unsupported role change type.');
        }

        if (
            $changeType === ActivityLog::ROLE_CHANGE_INITIAL_ASSIGNMENT
            && $role->name !== config('foundation.roles.default', 'user')
        ) {
            throw ValidationException::withMessages([
                'roles' => 'Initial assignment must use the configured default role.',
            ]);
        }

        if (
            $changeType === ActivityLog::ROLE_CHANGE_APPROVAL
            && (! $approvedApplication || ! $this->isApprovalRequiredRole($role))
        ) {
            throw new AuthorizationException(
                'Staff roles can only be granted through an approved role application.'
            );
        }

        $actor = $changedBy ?? auth()->user();
        $actor = $actor instanceof User ? $actor : null;

        if (
            $changeType === ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT
            && ($actor === null || ! AdminDashboardAccess::isSuperAdmin($actor))
        ) {
            throw new AuthorizationException('Only a Super Admin can directly assign or change roles.');
        }

        if (
            $changeType === ActivityLog::ROLE_CHANGE_APPROVAL
            && (
                $actor === null
                || ! AdminDashboardAccess::isSuperAdmin($actor)
                || ! $actor->can('review role applications')
            )
        ) {
            throw new AuthorizationException('An authorized reviewer must be recorded when approving a role change.');
        }

        return $actor;
    }

    private function isApprovalRequiredRole(Role $role): bool
    {
        return in_array($role->name, config('foundation.roles.approval_required', []), true);
    }

    /**
     * @param  array<int, Role>  $roles
     */
    private function assertNoConflictingRoles(array $roles): void
    {
        $roleNames = collect($roles)->map(
            static fn (Role $role): string => $role->name
        );

        foreach (config('foundation.roles.mutually_exclusive', []) as $group) {
            if ($roleNames->intersect($group)->count() > 1) {
                throw ValidationException::withMessages([
                    'roles' => 'Fund Manager and Assistance Admin roles cannot be assigned simultaneously.',
                ]);
            }
        }
    }

    private function ensureNoPendingRoleApplication(
        User $user,
        string $changeType,
        Role|array|null $targetRoles = null
    ): void
    {
        $targets = $targetRoles instanceof Role
            ? [$targetRoles]
            : (array) $targetRoles;
        $targetsStaffRole = collect($targets)->contains(
            fn (Role $role): bool => $this->isApprovalRequiredRole($role)
        );

        if (
            $changeType === ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT
            && $targetsStaffRole
            && $this->users->pendingRoleApplicationForUpdate($user) instanceof RoleRequestApplication
        ) {
            throw ValidationException::withMessages([
                'roles' => 'This user has a pending role application. Approve or reject it through the role application review flow.',
            ]);
        }
    }

    public function cleanupLegacyDuplicateRole(
        User $user,
        Role $roleToRemove,
        Role $roleToKeep,
        User $actor,
        string $reason
    ): void {
        if (! AdminDashboardAccess::isSuperAdmin($actor)) {
            throw new AuthorizationException('Only a Super Admin can clean up legacy role assignments.');
        }

        if (
            $roleToRemove->guard_name !== 'web'
            || $roleToKeep->guard_name !== 'web'
            || $roleToRemove->is($roleToKeep)
        ) {
            throw new InvalidArgumentException('Legacy cleanup requires two different web-guard roles.');
        }

        if (blank($reason)) {
            throw ValidationException::withMessages([
                'reason' => 'A reason is required for legacy role cleanup.',
            ]);
        }

        $this->roleAssignments->transaction(function () use ($user, $roleToRemove, $roleToKeep, $actor, $reason): void {
            $lockedUser = $this->roleAssignments->lockUser((int) $user->getKey());
            $currentRoles = $this->roleAssignments->lockAssignedRoles($lockedUser);
            $currentRoleIds = $currentRoles->modelKeys();
            $expectedRoleIds = [$roleToRemove->getKey(), $roleToKeep->getKey()];
            sort($currentRoleIds);
            sort($expectedRoleIds);

            if ($currentRoleIds !== $expectedRoleIds) {
                throw ValidationException::withMessages([
                    'roles' => 'Legacy cleanup stopped because the account does not have exactly the specified role pair.',
                ]);
            }

            $removedRole = $currentRoles->firstWhere('id', $roleToRemove->getKey());
            $retainedRole = $currentRoles->firstWhere('id', $roleToKeep->getKey());

            if (! $removedRole instanceof Role || ! $retainedRole instanceof Role) {
                throw ValidationException::withMessages([
                    'roles' => 'Legacy cleanup could not verify the specified role assignments.',
                ]);
            }

            $this->roleAssignments->removeRole($lockedUser, $removedRole);
            $this->activityLogs->recordRoleChange(
                $lockedUser,
                $removedRole,
                $retainedRole,
                ActivityLog::ROLE_CHANGE_LEGACY_CLEANUP,
                $reason,
                $actor
            );
        });
    }
}
