<?php
namespace App\Repositories;

use App\Contracts\RoleRequestApplicationInterface;
use App\Models\MasterDataItem;
use App\Models\RoleRequestApplication;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class RoleRequestApplicationRepository extends BaseRepository implements RoleRequestApplicationInterface
{
    public function __construct()
    {
        parent::__construct('RoleRequestApplication');
    }
    public function transaction(\Closure $callback): mixed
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
        return MasterDataItem::query()
            ->whereHas('category', function ($query) {
                $query->where('key', 'status');
            })
            ->where('key', $key)
            ->where('is_active', true)
            ->value('id') ?? throw new \Illuminate\Database\Eloquent\ModelNotFoundException(
            "Status [{$key}] was not found."
        );
    }

    /**
     * Get applications submitted by a specific user.
     */
    public function getUserApplications(
        User $user
    ): LengthAwarePaginator {
        return $this->query()
            ->with([
                'requestedRole',
                'status',
                'reviewer',
            ])
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10);
    }

    /**
     * Get pending applications for Super Admin review.
     */
    public function getPendingApplications(): LengthAwarePaginator
    {
        return $this->query()
            ->with([
                'user',
                'requestedRole',
                'status',
            ])
            ->whereHas('status', function ($query) {
                $query->where('key', 'pending');
            })
            ->latest()
            ->paginate(10);
    }
/**
 * Find an application for update with a row lock.
 */
    public function findForUpdate(int $applicationId): RoleRequestApplication
    {
        return $this->query()
            ->with('status')
            ->lockForUpdate()
            ->findOrFail($applicationId);
    }
}
