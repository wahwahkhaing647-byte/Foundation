<?php

namespace App\Services;

use App\Contracts\ActivityLogInterface;
use App\Models\ActivityLog;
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
    ];

    public function __construct(
        private readonly ActivityLogInterface $activityLogs
    ) {}

    public function record(
        string $action,
        string $module,
        string $description,
        ?Model $subject = null,
        array $properties = []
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
            'user_id' => Auth::id(),
            'action' => trim($action),
            'module' => trim($module),
            'description' => trim($description),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $this->safeProperties($properties) ?: null,
        ]);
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

    private function safeProperties(array $properties): array
    {
        $safeProperties = [];

        foreach (array_intersect_key($properties, array_flip(self::SAFE_PROPERTY_KEYS)) as $key => $value) {
            if (in_array($key, ['project_id', 'role_id'], true)) {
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
