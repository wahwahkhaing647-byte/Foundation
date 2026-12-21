<?php
namespace App\Repositories;

use App\Contracts\UserInterface;
use App\Models\Role;
use App\Models\RoleRequestApplication;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class UserRepository extends BaseRepository implements UserInterface
{
    public function __construct()
    {
        parent::__construct('User');
    }
    public function getByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function create(array $data): User
    {
        return User::query()->create($data);
    }

    public function getRoleIds(User $user): array
    {
        return $user->roles()->pluck('id')->toArray();
    }

    public function findUserOrFail(int $userId): User
    {
        return User::query()->findOrFail($userId);
    }

    public function lockForUpdate(int $userId): User
    {
        return User::query()->lockForUpdate()->findOrFail($userId);
    }

    public function paginateForAdministration(array $filters): LengthAwarePaginator
    {
        $query = User::query()
            ->select(['id', 'first_name', 'middle_name', 'last_name', 'email', 'email_verified_at', 'created_at'])
            ->with([
                'roles' => fn ($roles) => $roles
                    ->select(['roles.id', 'roles.name', 'roles.guard_name'])
                    ->with(['permissions' => fn ($permissions) => $permissions->select('permissions.id')]),
            ])
            ->withCount('roles');

        if (filled($filters['search'] ?? null)) {
            $term = trim($filters['search']);
            $query->where(function (Builder $query) use ($term): void {
                $query->where('first_name', 'like', "%{$term}%")
                    ->orWhere('middle_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhereHas('roles', fn (Builder $roles) => $roles->where('name', 'like', "%{$term}%"));
            });
        }

        if (filled($filters['role'] ?? null)) {
            $query->whereHas('roles', fn (Builder $roles) => $roles->where('roles.id', $filters['role']));
        }

        if (($filters['verified'] ?? null) === 'verified') {
            $query->whereNotNull('email_verified_at');
        } elseif (($filters['verified'] ?? null) === 'unverified') {
            $query->whereNull('email_verified_at');
        }

        $sort = $filters['sort'] ?? 'created_at';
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

    public function loadForAdministration(User $user): User
    {
        return $user->load(['roles.permissions']);
    }

    public function updateAccount(User $user, array $data): User
    {
        $user->update($data);

        return $user->refresh()->load('roles');
    }

    public function loadRoles(User $user): User
    {
        return $user->load('roles');
    }

    public function refreshWithRoles(User $user): User
    {
        return $user->refresh()->load('roles');
    }

    public function pendingRoleApplicationForUpdate(User $user): ?RoleRequestApplication
    {
        return $user->roleApplications()
            ->whereHas('status', fn (Builder $status) => $status->where('key', 'pending'))
            ->lockForUpdate()
            ->first();
    }

    public function pendingRoleApplication(User $user): ?RoleRequestApplication
    {
        return $user->roleApplications()
            ->whereHas('status', fn (Builder $status) => $status->where('key', 'pending'))
            ->with('requestedRole')
            ->first();
    }

    public function deleteUser(User $user): void
    {
        $user->delete();
    }

    public function hasFinancialHistory(User $user): bool
    {
        return $user->donations()->exists()
            || $user->financialAssistanceApplications()->exists();
    }
}
