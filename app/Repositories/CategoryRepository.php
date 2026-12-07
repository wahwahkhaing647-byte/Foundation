<?php
namespace App\Repositories;

use App\Contracts\CategoryInterface;
use App\Models\Category;
use App\Models\MasterDataItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CategoryRepository extends BaseRepository implements CategoryInterface
{
    public function __construct()
    {
        parent::__construct('Category');
    }

    public function search(array $filters): LengthAwarePaginator
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);
        $query->addSelect('categories.created_at');

        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $query->where(function (Builder $query) use ($search): void {
                $query->where('categories.name', 'like', "%{$search}%")
                    ->orWhere('categories.description', 'like', "%{$search}%");
            });
        }

        if (filled($filters['status_id'] ?? null)) {
            $query->where('categories.status_id', $filters['status_id']);
        }

        return $query
            ->orderByDesc('categories.created_at')
            ->orderByDesc('categories.id')
            ->paginate(15)
            ->withQueryString();
    }

    public function allByRole(string $role)
    {
        return $this->search([
            'search'    => request()->query('search'),
            'status_id' => request()->query('status_id'),
        ]);
    }

    public function statusesForFilter(): Collection
    {
        return MasterDataItem::query()
            ->where('is_active', true)
            ->whereHas('category', static fn (Builder $query): Builder => $query
                ->where('key', 'category-status')
                ->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);
    }

    public function activeForPublicHome(): Collection
    {
        return Category::query()
            ->whereHas('status', $this->activeCategoryStatusConstraint())
            ->with('media:id,mediable_id,mediable_type,url,mime_type')
            ->orderBy('name')
            ->get();
    }

    public function findActiveForPublicHome(int $categoryId): ?Category
    {
        return Category::query()
            ->whereHas('status', $this->activeCategoryStatusConstraint())
            ->with('media:id,mediable_id,mediable_type,url,mime_type')
            ->find($categoryId);
    }

    public function findByIdWithProjectCount(int $categoryId): Category
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        return $query
            ->withCount('projects')
            ->findOrFail($categoryId);
    }

    private function activeCategoryStatusConstraint(): \Closure
    {
        return static fn (Builder $query): Builder => $query
            ->where('key', 'active')
            ->where('is_active', true)
            ->whereHas('category', static fn (Builder $categoryQuery): Builder => $categoryQuery
                ->where('key', 'category-status')
                ->where('is_active', true));
    }

}
