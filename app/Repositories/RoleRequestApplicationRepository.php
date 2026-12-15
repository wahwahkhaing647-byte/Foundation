<?php
namespace App\Repositories;

use App\Contracts\RoleRequestApplicationInterface;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\RoleApplicationDetail;
use App\Models\RoleRequestApplication;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class RoleRequestApplicationRepository extends BaseRepository implements RoleRequestApplicationInterface
{
    public function __construct()
    {
        parent::__construct('RoleRequestApplication');
    }

    public function transaction(Closure $callback): mixed
    {
        return DB::transaction($callback);
    }

    /**
     * Check whether the user has a pending application.
     */
    public function hasPendingApplication(User $user): bool
    {
        return $this->query()
            ->where('user_id', $user->id)
            ->whereHas('status', function ($query) {
                $query->where('key', 'pending');
            })
            ->exists();
    }

    public function statusId(string $key): int
    {
        $statusId = MasterDataItem::query()
            ->whereHas('category', function ($query) {
                $query->where('key', 'status');
            })
            ->where('key', $key)
            ->where('is_active', true)
            ->value('id');

        if ($statusId === null) {
            throw new ModelNotFoundException("Status [{$key}] was not found.");
        }

        return (int) $statusId;
    }

    public function requestedRoleId(string $name): ?int
    {
        $id = Role::query()
            ->where('guard_name', 'web')
            ->where('name', $name)
            ->whereIn(
                'name',
                config('foundation.roles.approval_required', [])
            )
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    public function getRequestableRoles(): Collection
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->whereIn(
                'name',
                config('foundation.roles.approval_required', [])
            )
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function createDetail(
        RoleRequestApplication $application,
        array $data
    ): RoleApplicationDetail {
        return $application->detail()->create($data);
    }

    /**
     * Get applications submitted by a specific user.
     */
    public function getUserApplications(
        User $user
    ): LengthAwarePaginator {
        return $this->applicationQuery()
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Get pending applications for Super Admin review.
     */
    public function getPendingApplications(): LengthAwarePaginator
    {
        return $this->applicationQuery()
            ->whereHas('status', function ($query) {
                $query->where('key', 'pending');
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();
    }

    public function getApplicationsForReview(): LengthAwarePaginator
    {
        return $this->applicationQuery()
            ->latest()
            ->paginate(10)
            ->withQueryString();
    }

    public function findForUpdate(int $applicationId): RoleRequestApplication
    {
        return $this->query()
            ->with('status')
            ->lockForUpdate()
            ->findOrFail($applicationId);
    }

    private function applicationQuery(): Builder
    {
        return $this->query()->with($this->getEagerLoads());
    }
}
