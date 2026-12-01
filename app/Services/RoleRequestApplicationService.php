<?php
namespace App\Services;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\RoleRequestApplication;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoleRequestApplicationService
{
    /**
     * Submit a role application.
     */
    public function submit(
        User $user,
        string $roleName,
        string $reason
    ): RoleRequestApplication {
        $allowedRoles = config('foundation.roles.approval_required', []);

        if (! in_array($roleName, $allowedRoles, true)) {
            throw ValidationException::withMessages([
                'requested_role' => 'This role cannot be requested.',
            ]);
        }

        return DB::transaction(function () use ($user, $roleName, $reason) {
            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->firstOrFail();

            if ($lockedUser->hasRole($role)) {
                throw ValidationException::withMessages([
                    'requested_role' => 'You already have this role.',
                ]);
            }

            $pendingStatusId = $this->statusId('pending');

            $hasPendingApplication = RoleRequestApplication::query()
                ->where('user_id', $lockedUser->getKey())
                ->where('status_id', $pendingStatusId)
                ->exists();

            if ($hasPendingApplication) {
                throw ValidationException::withMessages([
                    'requested_role' => 'You already have a pending role application.',
                ]);
            }

            return RoleRequestApplication::query()->create([
                'user_id'           => $lockedUser->getKey(),
                'requested_role_id' => $role->getKey(),
                'status_id'         => $pendingStatusId,
                'request_reason'    => $reason,
            ]);
        });
    }

    /**
     * Get the current user's application history.
     */
    public function myApplications(User $user): LengthAwarePaginator
    {
        return RoleRequestApplication::query()
            ->with(['requestedRole', 'status', 'reviewer'])
            ->where('user_id', $user->getKey())
            ->latest()
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Get all pending applications for Super Admin.
     */
    public function pendingApplications(): LengthAwarePaginator
    {
        return RoleRequestApplication::query()
            ->with(['user', 'requestedRole', 'status'])
            ->where('status_id', $this->statusId('pending'))
            ->latest()
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * Approve an application and assign the requested role.
     */
    public function approve(
        int $applicationId,
        User $reviewer,
        ?string $note = null
    ): RoleRequestApplication {
        return DB::transaction(function () use ($applicationId, $reviewer, $note) {
            $applicationSnapshot = RoleRequestApplication::query()
                ->findOrFail($applicationId);

            $user = User::query()
                ->whereKey($applicationSnapshot->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $application = RoleRequestApplication::query()
                ->whereKey($applicationId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensurePending($application);

            $role = $application->requestedRole;

            if (! $role || $role->guard_name !== 'web') {
                throw ValidationException::withMessages([
                    'application' => 'The requested role is unavailable.',
                ]);
            }

            if (! $user->hasRole($role)) {
                $user->assignRole($role);
            }

            $application->update([
                'status_id'   => $this->statusId('approved'),
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);

            return $application->fresh([
                'user',
                'requestedRole',
                'status',
                'reviewer',
            ]);
        });
    }

    /**
     * Reject an application without deleting its history.
     */
    public function reject(
        int $applicationId,
        User $reviewer,
        string $note
    ): RoleRequestApplication {
        return DB::transaction(function () use ($applicationId, $reviewer, $note) {
            $applicationSnapshot = RoleRequestApplication::query()
                ->findOrFail($applicationId);

            User::query()
                ->whereKey($applicationSnapshot->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $application = RoleRequestApplication::query()
                ->whereKey($applicationId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensurePending($application);

            $application->update([
                'status_id'   => $this->statusId('rejected'),
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);

            return $application->fresh([
                'user',
                'requestedRole',
                'status',
                'reviewer',
            ]);
        });
    }

    /**
     * Resolve a status ID from centralized master data.
     */
    private function statusId(string $key): int
    {
        $category = MasterDataCategory::query()
            ->where('key', 'status')
            ->firstOrFail();

        return (int) MasterDataItem::query()
            ->where('master_data_category_id', $category->getKey())
            ->where('key', $key)
            ->where('is_active', true)
            ->value('id')
            ?: throw ValidationException::withMessages([
            'status' => "The {$key} status is not configured.",
        ]);
    }

    /**
     * Prevent reviewing an application more than once.
     */
    private function ensurePending(
        RoleRequestApplication $application
    ): void {
        if ($application->status_id !== $this->statusId('pending')) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been reviewed.',
            ]);
        }
    }
}
