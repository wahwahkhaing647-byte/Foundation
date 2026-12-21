<?php

namespace App\Repositories;

use App\Contracts\ActivityLogInterface;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ActivityLogRepository implements ActivityLogInterface
{
    public function __construct(
        private readonly ActivityLog $model
    ) {}

    public function append(array $attributes): ActivityLog
    {
        return $this->model->newQuery()->create($attributes);
    }

    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = $this->model->newQuery()
            ->with('actor')
            ->when($filters['user_id'] ?? null, static fn (Builder $query, int|string $userId) => $query
                ->where('user_id', $userId))
            ->when($filters['module'] ?? null, static fn (Builder $query, string $module) => $query
                ->where('module', $module))
            ->when($filters['action'] ?? null, static fn (Builder $query, string $action) => $query
                ->where('action', $action))
            ->when($filters['from'] ?? null, static fn (Builder $query, string $from) => $query
                ->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, static fn (Builder $query, string $to) => $query
                ->whereDate('created_at', '<=', $to));

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $term = "%{$search}%";
            $query->where(static function (Builder $query) use ($term): void {
                $query->where('action', 'like', $term)
                    ->orWhere('module', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhereHas('actor', static fn (Builder $actor) => $actor
                        ->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('email', 'like', $term));
            });
        }

        $options = config('pagination.options', [10, 20, 50, 100]);
        $default = (int) config('pagination.default', 10);
        $perPage = (int) ($filters['per_page'] ?? $default);

        if (! in_array($perPage, $options, true)) {
            $perPage = $default;
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginateRoleChangesFor(User $subject): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->with('actor')
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->where('module', 'User Management')
            ->whereIn('action', ['Role Assigned', 'Role Removed', 'Legacy Role Cleanup'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();
    }

    public function filterOptions(): array
    {
        return [
            'users' => User::query()
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(['id', 'first_name', 'middle_name', 'last_name']),
            'modules' => $this->model->newQuery()->distinct()->orderBy('module')->pluck('module'),
            'actions' => $this->model->newQuery()->distinct()->orderBy('action')->pluck('action'),
        ];
    }
}
