<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class AdminDashboardAccess
{
    public const DISBURSEMENT_PERMISSION = 'manage disbursements';

    private const DISBURSEMENT_ROLES = [
        'super-admin',
        'fund-manager',
    ];

    public const MEMBER_ONLY_PERMISSIONS = [
        'donate',
        'view own donations',
        'submit assistance applications',
        'view own assistance applications',
        'view own payments',
    ];

    private const DASHBOARD_PERMISSIONS = [
        'access-admin-dashboard',
        'manage users',
        'manage roles',
        'manage permissions',
        'manage system permissions',
        'manage master data',
        'review role applications',
        'review assistance applications',
        'view funds',
    ];

    /**
     * Only administrative capabilities grant access to the admin workspace.
     */
    public static function allows(User $user): bool
    {
        return self::rolePermissions($user)
            ->contains(fn ($permission): bool => $permission->guard_name === 'web'
                && in_array($permission->name, self::DASHBOARD_PERMISSIONS, true));
    }

    /**
     * A stable system capability, not a role-name check and not a list of
     * every module permission currently registered in the database.
     */
    public static function isSuperAdmin(User $user): bool
    {
        return self::rolePermissions($user)->contains(
            fn ($permission): bool => $permission->guard_name === 'web'
            && $permission->name === 'manage system permissions'
        );
    }

    public static function hasRolePermission(User $user, string $permissionName): bool
    {
        return self::rolePermissions($user)->contains(
            fn ($permission): bool => $permission->guard_name === 'web'
                && $permission->name === $permissionName
        );
    }

    /**
     * @return EloquentCollection<int, \App\Models\Permission>
     */
    public static function rolePermissions(User $user): EloquentCollection
    {
        $roles = self::assignedRoles($user);

        if (
            request()->routeIs('role.*')
            && request()->user()?->is($user)
        ) {
            $activeRole = request()->attributes->get('activeRole');

            if (
                ! $activeRole instanceof Role
                || ! $roles->contains('id', $activeRole->getKey())
            ) {
                return new EloquentCollection;
            }

            $roles = new EloquentCollection([$activeRole]);
        }

        return self::permissionsForRoles($roles);
    }

    /**
     * @return EloquentCollection<int, \App\Models\Permission>
     */
    public static function assignedRolePermissions(User $user): EloquentCollection
    {
        return self::permissionsForRoles(self::assignedRoles($user));
    }

    private static function permissionsForRoles(EloquentCollection $roles): EloquentCollection
    {
        $permissions = $roles
            ->loadMissing('permissions')
            ->flatMap(fn (Role $role) => $role->permissions)
            ->where('guard_name', 'web')
            ->unique('id')
            ->values();

        return new EloquentCollection($permissions->all());
    }

    public static function isStaffRole(User $user): bool
    {
        $staffRoles = config('foundation.roles.approval_required', []);

        if (! is_array($staffRoles) || $staffRoles === []) {
            return false;
        }

        return self::assignedRoles($user)
            ->contains(
                fn (Role $role): bool => in_array($role->name, $staffRoles, true)
            );
    }

    public static function isMemberOnlyPermission(string $ability): bool
    {
        return in_array($ability, self::MEMBER_ONLY_PERMISSIONS, true);
    }

    public static function canAssignRolePermission(
        string $roleName,
        string $permissionName
    ): bool {
        return $permissionName !== self::DISBURSEMENT_PERMISSION
            || in_array($roleName, self::DISBURSEMENT_ROLES, true);
    }

    /**
     * @return Collection<int, Role>
     */
    public static function assignedRoles(User $user): EloquentCollection
    {
        if ($user->relationLoaded('roles')) {
            $loadedRoles = $user->getRelation('roles');

            if (
                $loadedRoles->isEmpty()
                || $loadedRoles->every(
                    fn (Role $role): bool => array_key_exists('guard_name', $role->getAttributes())
                )
            ) {
                return new EloquentCollection(
                    $loadedRoles
                        ->where('guard_name', 'web')
                        ->sortBy('name')
                        ->values()
                        ->all()
                );
            }
        }

        return $user->roles()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get(['roles.id', 'roles.name', 'roles.guard_name']);
    }

    public static function activeRole(User $user): ?Role
    {
        return self::assignedRoles($user)->first();
    }

    public static function dashboardUrlFor(User $user): string
    {
        if (! self::allows($user)) {
            return route('user.home');
        }

        $role = self::activeRole($user);

        return $role
            ? route('role.dashboard', ['roleSlug' => self::slugFor($role)])
            : route('home');
    }

    public static function postLoginUrlFor(User $user): string
    {
        return self::dashboardUrlFor($user);
    }

    public static function profileUrlFor(User $user): string
    {
        if (! self::allows($user)) {
            return route('profile.edit');
        }

        $role = self::activeRole($user);

        return $role
            ? route('role.profile', ['roleSlug' => self::slugFor($role)])
            : route('profile.edit');
    }

    public static function slugFor(Role $role): string
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name', 'guard_name']);

        return self::slugsForRoles($roles, $roles)[$role->getKey()] ?? self::baseSlug($role);
    }

    /**
     * @param  Collection<int, Role>  $roles
     * @param  Collection<int, Role>|null  $allRoles
     * @return array<int, string>
     */
    public static function slugsForRoles(Collection $roles, ?Collection $allRoles = null): array
    {
        $allRoles ??= Role::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name', 'guard_name']);
        $counts = $allRoles->countBy(fn (Role $candidate): string => self::baseSlug($candidate));

        return $roles->mapWithKeys(function (Role $role) use ($counts): array {
            $base = self::baseSlug($role);

            return [$role->getKey() => $counts->get($base) > 1 ? "{$base}--{$role->getKey()}" : $base];
        })->all();
    }

    /**
     * @return array{role: Role|null, allRoles: Collection<int, Role>}
     */
    public static function resolveSlug(string $slug): array
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name', 'guard_name']);
        $slugs = self::slugsForRoles($roles, $roles);
        $role = $roles->first(fn (Role $candidate): bool => ($slugs[$candidate->getKey()] ?? null) === $slug);

        return ['role' => $role, 'allRoles' => $roles];
    }

    private static function baseSlug(Role $role): string
    {
        return Str::slug($role->name) ?: 'role';
    }
}
