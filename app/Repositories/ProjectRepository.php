<?php
namespace App\Repositories;

use App\Contracts\ProjectInterface;
use App\Models\Category;
use App\Models\MasterDataItem;
use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ProjectRepository extends BaseRepository implements ProjectInterface
{
    public function __construct()
    {
        parent::__construct('Project');
    }

    public function search(array $filters): LengthAwarePaginator
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $query->where(function (Builder $query) use ($search): void {
                $query->where('projects.project_code', 'like', "%{$search}%")
                    ->orWhere('projects.name', 'like', "%{$search}%")
                    ->orWhereHas('category', function (Builder $categoryQuery) use ($search): void {
                        $categoryQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        foreach (['category_id', 'status_id'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where("projects.{$column}", $filters[$column]);
            }
        }

        return $query
            ->orderByDesc('projects.created_at')
            ->orderByDesc('projects.id')
            ->paginate(5)
            ->withQueryString();
    }

    public function publicSearch(array $filters): LengthAwarePaginator
    {
        $query               = $this->publicProjectsQuery();
        $requestedCategoryId = $filters['category'] ?? null;

        if (filled($requestedCategoryId)) {
            $categoryId = filter_var($requestedCategoryId, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);

            $query->where('projects.category_id', $categoryId === false ? -1 : $categoryId);
        }

        return $query
            ->orderByDesc('projects.created_at')
            ->orderByDesc('projects.id')
            ->paginate(8)
            ->withQueryString();
    }

    public function visibleOnPublicHome(): Collection
    {
        return $this->publicProjectsQuery()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function findPubliclyVisible(int $projectId): ?Project
    {
        return $this->publicProjectsQuery()
            ->whereKey($projectId)
            ->first();
    }

    public function categoriesForFilter(): Collection
    {
        return Category::query()
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function statusesForFilter(): Collection
    {
        return MasterDataItem::query()
            ->where('is_active', true)
            ->whereHas('category', static fn(Builder $query): Builder => $query
                    ->where('key', 'project-status')
                    ->where('is_active', true))
            ->whereIn('key', ['active', 'inactive'])
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);
    }

    public function categoriesForForm(?int $projectId = null): Collection
    {
        $currentCategoryId = $projectId
            ? Project::query()->whereKey($projectId)->value('category_id')
            : null;

        return Category::query()
            ->with('status:id,key,value,label')
            ->where(function (Builder $query) use ($currentCategoryId): void {
                $query->whereHas('status', $this->activeCategoryStatusConstraint());

                if ($currentCategoryId !== null) {
                    $query->orWhere('id', $currentCategoryId);
                }
            })
            ->orderBy('name')
            ->get();
    }

    public function canSelectCategory(int $categoryId, ?int $projectId = null, bool $lock = false): bool
    {
        if ($projectId !== null) {
            $projectQuery = Project::query()->whereKey($projectId);
            $project      = $lock
                ? $projectQuery->lockForUpdate()->first(['id', 'category_id'])
                : $projectQuery->first(['id', 'category_id']);

            if (! $project) {
                return false;
            }

            if ((int) $project->category_id === $categoryId) {
                return true;
            }
        }

        $categoryQuery = Category::query()
            ->whereKey($categoryId)
            ->whereHas('status', $this->activeCategoryStatusConstraint());

        return $lock
            ? (bool) $categoryQuery->lockForUpdate()->first(['id'])
            : $categoryQuery->exists();
    }

    private function publicProjectsQuery(): Builder
    {
        return Project::query()
            ->with([
                'category:id,name,status_id',
                'category.status:id,key,is_active,master_data_category_id',
                'category.status.category:id,key,is_active',
                'status:id,key,value,label,is_active,master_data_category_id',
                'status.category:id,key,is_active',
                'media' => static function (MorphMany $relation): void {
                    $relation
                        ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/webp'])
                        ->select(['id', 'mediable_id', 'mediable_type', 'url', 'original_filename', 'mime_type']);
                },
            ])
            ->whereHas('status', $this->activeProjectStatusConstraint())
            ->whereHas('category.status', $this->activeCategoryStatusConstraint());
    }

    private function activeCategoryStatusConstraint(): \Closure
    {
        return static fn(Builder $query): Builder => $query
            ->where('key', 'active')
            ->where('is_active', true)
            ->whereHas('category', static fn(Builder $categoryQuery): Builder => $categoryQuery
                    ->where('key', 'category-status')
                    ->where('is_active', true));
    }

    private function activeProjectStatusConstraint(): \Closure
    {
        return static fn(Builder $query): Builder => $query
            ->where('key', 'active')
            ->where('is_active', true)
            ->whereHas('category', static fn(Builder $categoryQuery): Builder => $categoryQuery
                    ->whereIn('key', ['project-status', 'status'])
                    ->where('is_active', true));
    }
}
