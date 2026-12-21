<?php
namespace App\Services;

use App\Contracts\RoleAssignmentInterface;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\RoleRequestApplication;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Repositories\UserRepository;
use App\Repositories\roleRepository;
use App\Support\AdminDashboardAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class users extends common
{
    public const FINANCIAL_HISTORY_DELETION_MESSAGE = 'This account cannot be permanently deleted because it has donation or financial assistance history. Please contact the Super Admin for assistance.';

    protected UserRepository $userRepository;

    public function __construct(
        UserRepository $userRepository,
        private readonly roleRepository $roleRepository,
        private readonly ActivityLogService $activityLogs,
        private readonly RoleAssignmentInterface $roleAssignment,
        private readonly UserPolicy $userPolicy
    ) {
        parent::__construct($userRepository);
        $this->userRepository = $userRepository;
    }

    // Role-specific logic, not CRUD
    public function assignRoleToUser($userId, $roleId)
    {
        $user = User::findOrFail($userId);
        $role = Role::query()
            ->where('guard_name', 'web')
            ->findOrFail($roleId);

        $actor = $this->assertSuperAdminCanAssignRoles();
        $this->roleAssignment->assignRole(
            $user,
            $role,
            ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            $actor
        );

        return $user;
    }

    public function getByEmail($email)
    {
        return $this->userRepository->getByEmail($email);
    }

    public function paginateForAdministration(array $filters): LengthAwarePaginator
    {
        $query = $this->userRepository->query()
            ->select(['id', 'first_name', 'middle_name', 'last_name', 'email', 'email_verified_at', 'is_active', 'created_at'])
            ->with([
                'roles'       => fn($roles)       => $roles
                    ->select(['roles.id', 'roles.name', 'roles.guard_name'])
                    ->with(['permissions' => fn($permissions) => $permissions->select('permissions.id')]),
            ])
            ->withCount('roles');

        if (! empty($filters['search'])) {
            $term = trim($filters['search']);
            $query->where(function (Builder $query) use ($term): void {
                $query->where('first_name', 'like', "%{$term}%")
                    ->orWhere('middle_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhereHas('roles', fn(Builder $roles) => $roles->where('name', 'like', "%{$term}%"));
            });
        }

        if (! empty($filters['role'])) {
            $query->whereHas('roles', fn(Builder $query) => $query->where('roles.id', $filters['role']));
        }

        if (($filters['verified'] ?? null) === 'verified') {
            $query->whereNotNull('email_verified_at');
        } elseif (($filters['verified'] ?? null) === 'unverified') {
            $query->whereNull('email_verified_at');
        }

        $sort      = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';

        if ($sort === 'name') {
            $query->orderBy('last_name', $direction)->orderBy('first_name', $direction);
        } elseif (in_array($sort, ['email', 'email_verified_at', 'created_at', 'roles_count'], true)) {
            $query->orderBy($sort, $direction);
        } else {
            $query->latest();
        }

        return $query->paginate(15)->withQueryString();
    }

    public function indexData(User $actor, array $filters, bool $isAjax): array
    {
        $actor->loadMissing('roles.permissions');
        $users = $this->paginateForAdministration($filters);
        $canUpdateUsers = $users->getCollection()->mapWithKeys(
            fn (User $user): array => [
                $user->getKey() => $this->userPolicy->update($actor, $user),
            ]
        );

        return [
            'users' => $users,
            'canUpdateUsers' => $canUpdateUsers,
            'roles' => $isAjax
                ? collect()
                : Role::query()->where('guard_name', 'web')->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ];
    }

    public function createFormData(User $actor): array
    {
        $canAssignRoles = AdminDashboardAccess::isSuperAdmin($actor);

        return [
            'roles' => $canAssignRoles ? $this->assignableRoles() : collect(),
            'canAssignRoles' => $canAssignRoles,
        ];
    }

    public function showData(User $actor, User $user): array
    {
        $user = $this->loadForAdministration($user);

        return [
            'user' => $user,
            'roleHistories' => $actor->can('view activity logs')
                ? $this->activityLogs->paginateRoleChangesFor($user)
                : null,
        ];
    }

    public function editFormData(User $actor, User $user): array
    {
        $user = $this->loadForAdministration($user);
        $canAssignRoles = AdminDashboardAccess::isSuperAdmin($actor);

        return [
            'user' => $user,
            'roles' => $canAssignRoles ? $this->assignableRoles() : collect(),
            'canAssignRoles' => $canAssignRoles,
            'pendingRoleApplication' => $canAssignRoles
                ? $this->pendingRoleApplication($user)
                : null,
        ];
    }

    public function loadForAdministration(User $user): User
    {
        return $user->load(['roles.permissions']);
    }

    public function pendingRoleApplication(User $user): ?RoleRequestApplication
    {
        return $this->userRepository->pendingRoleApplication($user);
    }

    private function assignableRoles(): EloquentCollection
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->withCount('permissions')
            ->orderBy('name')
            ->get();
    }

    public function createForAdministration(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $roleIds = $data['roles'] ?? [];
            unset($data['roles'], $data['roles_present']);

            $user = $this->userRepository->create($data);

            if ($roleIds === []) {
                $this->roleAssignment->assignDefaultRole($user);
            } else {
                $actor = $this->assertSuperAdminCanAssignRoles();
                $this->roleAssignment->syncRoles(
                    $user,
                    $this->resolveRoles($roleIds),
                    ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
                    $actor
                );
            }

            $user->load('roles');
            $this->activityLogs->record(
                'User Created',
                'User Management',
                'User created.',
                $user
            );
            return $user;
        });
    }

    public function updateForAdministration(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $hasRoleChange = array_key_exists('roles', $data);
            $roleIds = $data['roles'] ?? [];
            unset($data['roles'], $data['roles_present']);

            $user = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if (blank($data['password'] ?? null)) {
                unset($data['password']);
            }

            $user->update($data);

            $user = $user->refresh()->load('roles');

            if ($hasRoleChange) {
                $actor = $this->assertSuperAdminCanAssignRoles();
                $roles = $this->resolveRoles($roleIds);
                $currentRoleIds = $user->roles
                    ->map(static fn (Role $role): int => (int) $role->getKey())
                    ->sort()
                    ->values()
                    ->all();
                $targetRoleIds = collect($roles)
                    ->map(static fn (Role $role): int => (int) $role->getKey())
                    ->sort()
                    ->values()
                    ->all();

                if (
                    AdminDashboardAccess::isStaffRole($user)
                    && count($roles) === 1
                    && $currentRoleIds !== $targetRoleIds
                ) {
                    $this->roleAssignment->requestRoleAssignmentChange(
                        $user,
                        $roles[0],
                        $actor
                    );
                } else {
                    $this->roleAssignment->syncRoles(
                        $user,
                        $roles,
                        ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
                        $actor
                    );
                }

                $user = $user->refresh()->load('roles');
            }

            return $user;
        });
    }

    public function setActiveForAdministration(User $user, bool $isActive): void
    {
        DB::transaction(function () use ($user, $isActive): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $lockedUser->is_active = $isActive;
            $lockedUser->save();
        });
    }

    private function assertSuperAdminCanAssignRoles(): User
    {
        $actor = auth()->user();

        if (! $actor instanceof User || ! AdminDashboardAccess::isSuperAdmin($actor)) {
            throw new AuthorizationException('Only a Super Admin can assign or change roles.');
        }

        return $actor;
    }

    /**
     * @return array<int, Role>
     */
    private function resolveRoles(array $roleIds): array
    {
        if ($roleIds === []) {
            throw ValidationException::withMessages([
                'roles' => 'At least one role must be assigned to each account.',
            ]);
        }

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->whereKey($roleIds)
            ->get()
            ->keyBy(fn (Role $role): int => (int) $role->getKey());

        if ($roles->count() !== count(array_unique($roleIds))) {
            throw ValidationException::withMessages([
                'roles' => 'One or more selected roles are unavailable for the web guard.',
            ]);
        }

        return collect(array_unique($roleIds))
            ->map(fn ($roleId): Role => $roles->get((int) $roleId))
            ->all();
    }

    public function deleteForAdministration(User $user): void
    {
        if (! $this->deleteAccount($user)) {
            throw ValidationException::withMessages([
                'deletion' => self::FINANCIAL_HISTORY_DELETION_MESSAGE,
            ]);
        }
    }

    public function deleteAccount(User $user): bool
    {
        return DB::transaction(function () use ($user): bool {
            $lockedUser = $this->userRepository->lockForUpdate((int) $user->getKey());

            if ($this->userRepository->hasFinancialHistory($lockedUser)) {
                return false;
            }

            $this->userRepository->deleteUser($lockedUser);

            return true;
        });
    }

}
