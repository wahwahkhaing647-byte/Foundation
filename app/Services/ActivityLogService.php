<?php

namespace App\Services;

use App\Contracts\ActivityLogInterface;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class ActivityLogService
{
    private const SAFE_PROPERTY_KEYS = [
        'amount',
        'new_status',
        'previous_status',
        'project_id',
        'role_id',
        'role_name',
        'old_role_id',
        'old_role_name',
        'new_role_id',
        'new_role_name',
        'change_type',
        'reason',
        'expense_code',
        'category_id',
        'payment_method',
        'transaction_reference',
        'paid_at',
        'review_note',
    ];

    public function __construct(
        private readonly ActivityLogInterface $activityLogs
    ) {}

    public function record(
        string $action,
        string $module,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?User $actor = null,
        bool $useAuthenticatedActor = true
    ): ActivityLog {
        if (trim($action) === '' || strlen($action) > 100) {
            throw new InvalidArgumentException('Activity log action must be between 1 and 100 characters.');
        }

        if (trim($module) === '' || strlen($module) > 100) {
            throw new InvalidArgumentException('Activity log module must be between 1 and 100 characters.');
        }

        if (trim($description) === '') {
            throw new InvalidArgumentException('Activity log description cannot be empty.');
        }

        if ($subject !== null && ! $subject->exists) {
            throw new InvalidArgumentException('Activity log subjects must already be persisted.');
        }

        return $this->activityLogs->append([
            'user_id' => $actor?->getKey() ?? ($useAuthenticatedActor ? Auth::id() : null),
            'action' => trim($action),
            'module' => trim($module),
            'description' => trim($description),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $this->safeProperties($properties) ?: null,
        ]);
    }

    public function recordRoleChange(
        User $subject,
        ?Role $oldRole,
        Role $newRole,
        string $changeType,
        ?string $reason = null,
        ?User $actor = null
    ): ActivityLog {
        if (! in_array($changeType, ActivityLog::ROLE_CHANGE_TYPES, true)) {
            throw new InvalidArgumentException('Unsupported role-change type.');
        }

        if (
            ($changeType === ActivityLog::ROLE_CHANGE_INITIAL_ASSIGNMENT && $oldRole !== null)
            || ($changeType === ActivityLog::ROLE_CHANGE_LEGACY_CLEANUP && $oldRole === null)
        ) {
            throw new InvalidArgumentException('The role-change type does not match the previous role.');
        }

        if (
            $newRole->guard_name !== 'web'
            || ($oldRole !== null && $oldRole->guard_name !== 'web')
        ) {
            throw new InvalidArgumentException('Role-change logs require web-guard roles.');
        }

        if ($reason !== null && strlen($reason) > 2000) {
            throw new InvalidArgumentException('Role-change reason must not exceed 2000 characters.');
        }

        $reason = blank($reason) ? null : trim($reason);
        $oldRoleName = $oldRole?->name ?? 'none';
        $action = $changeType === ActivityLog::ROLE_CHANGE_LEGACY_CLEANUP
            ? 'Legacy Role Cleanup'
            : 'Role Assigned';
        $description = $changeType === ActivityLog::ROLE_CHANGE_LEGACY_CLEANUP
            ? "Legacy cleanup removed duplicate role [{$oldRoleName}] and retained [{$newRole->name}]."
            : "{$changeType} role assignment from [{$oldRoleName}] to [{$newRole->name}].";

        $isInitialAssignment = $changeType === ActivityLog::ROLE_CHANGE_INITIAL_ASSIGNMENT;

        return $this->record(
            $action,
            'User Management',
            $description,
            $subject,
            [
                'old_role_id' => $oldRole?->getKey(),
                'old_role_name' => $oldRole?->name,
                'new_role_id' => $newRole->getKey(),
                'new_role_name' => $newRole->name,
                'change_type' => $changeType,
                'reason' => $reason,
                'role_id' => $newRole->getKey(),
                'role_name' => $newRole->name,
            ],
            $isInitialAssignment ? null : $actor,
            ! $isInitialAssignment
        );
    }

    public function recordRoleRemoval(
        User $subject,
        Role $role,
        string $changeType,
        ?string $reason = null,
        ?User $actor = null
    ): ActivityLog {
        if (! in_array($changeType, ActivityLog::ROLE_CHANGE_TYPES, true)) {
            throw new InvalidArgumentException('Unsupported role-change type.');
        }

        if ($role->guard_name !== 'web') {
            throw new InvalidArgumentException('Role-removal logs require web-guard roles.');
        }

        if ($reason !== null && strlen($reason) > 2000) {
            throw new InvalidArgumentException('Role-change reason must not exceed 2000 characters.');
        }

        $reason = blank($reason) ? null : trim($reason);

        return $this->record(
            'Role Removed',
            'User Management',
            "{$changeType} role removal for [{$role->name}].",
            $subject,
            [
                'old_role_id' => $role->getKey(),
                'old_role_name' => $role->name,
                'change_type' => $changeType,
                'reason' => $reason,
                'role_id' => $role->getKey(),
                'role_name' => $role->name,
            ],
            $actor
        );
    }

    public function paginate(array $filters = []): LengthAwarePaginator
    {
        return $this->activityLogs->paginate($filters);
    }

    public function getIndexData(array $filters = []): array
    {
        return [
            'logs' => $this->activityLogs->paginate($filters),
            ...$this->activityLogs->filterOptions(),
        ];
    }

    public function paginateRoleChangesFor(User $subject): LengthAwarePaginator
    {
        return $this->activityLogs->paginateRoleChangesFor($subject);
    }

    private function safeProperties(array $properties): array
    {
        $safeProperties = [];

        foreach (array_intersect_key($properties, array_flip(self::SAFE_PROPERTY_KEYS)) as $key => $value) {
            if ($key === 'old_role_id' || $key === 'new_role_id') {
                if ($key === 'old_role_id' && $value === null) {
                    $safeProperties[$key] = null;

                    continue;
                }

                if (
                    ! (is_int($value) || is_string($value))
                    || filter_var($value, FILTER_VALIDATE_INT) === false
                    || (int) $value < 1
                ) {
                    throw new InvalidArgumentException("Activity log property [{$key}] must be a positive role ID.");
                }

                $safeProperties[$key] = (int) $value;

                continue;
            }

            if ($key === 'old_role_name' || $key === 'new_role_name') {
                if ($key === 'old_role_name' && $value === null) {
                    $safeProperties[$key] = null;

                    continue;
                }

                if (! is_string($value) || trim($value) === '' || strlen($value) > 255) {
                    throw new InvalidArgumentException("Activity log property [{$key}] must be a non-empty role name.");
                }

                $safeProperties[$key] = trim($value);

                continue;
            }

            if ($key === 'change_type') {
                if (! is_string($value) || ! in_array($value, ActivityLog::ROLE_CHANGE_TYPES, true)) {
                    throw new InvalidArgumentException('Activity log change type is invalid.');
                }

                $safeProperties[$key] = $value;

                continue;
            }

            if ($key === 'reason') {
                if ($value !== null && (! is_string($value) || strlen($value) > 2000)) {
                    throw new InvalidArgumentException('Activity log reason must be text no longer than 2000 characters.');
                }

                $safeProperties[$key] = blank($value) ? null : trim($value);

                continue;
            }

            if ($key === 'review_note') {
                if ($value !== null && (! is_string($value) || strlen($value) > 2000)) {
                    throw new InvalidArgumentException('Activity log review_note must be text no longer than 2000 characters.');
                }

                $safeProperties[$key] = blank($value) ? null : trim($value);

                continue;
            }

            if ($key === 'transaction_reference') {
                if ($value !== null && (! is_string($value) || strlen($value) > 255)) {
                    throw new InvalidArgumentException('Activity log transaction_reference must be text no longer than 255 characters.');
                }

                $safeProperties[$key] = blank($value) ? null : trim($value);

                continue;
            }

            if (in_array($key, ['project_id', 'role_id', 'category_id'], true)) {
                if (
                    (is_int($value) || is_string($value))
                    && filter_var($value, FILTER_VALIDATE_INT) !== false
                    && (int) $value > 0
                ) {
                    $safeProperties[$key] = (int) $value;
                }

                continue;
            }

            if ($key === 'amount') {
                if (is_numeric($value)) {
                    $safeProperties[$key] = $value;
                }

                continue;
            }

            if (is_string($value) && trim($value) !== '' && strlen($value) <= 100) {
                $safeProperties[$key] = trim($value);
            }
        }

        return $safeProperties;
    }
}
