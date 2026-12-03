<?php
namespace App\Repositories;

use App\Contracts\CategoryInterface;
use App\Models\Category;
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

    public function visibleOnPublicHome(): Collection
    {
        return Category::query()
            ->with([
                'status:id,key,value,label,master_data_category_id',
                'status.category:id,key,is_active',
            ])
            ->withCount([
                'projects as active_projects_count' => fn (Builder $query): Builder => $query
                    ->whereHas('status', $this->activeStatusConstraint()),
            ])
            ->whereHas('status', $this->activeStatusConstraint())
            ->orderBy('name')
            ->get();
    }

    private function activeStatusConstraint(): \Closure
    {
        return static fn (Builder $query): Builder => $query
            ->where('key', 'active')
            ->where('is_active', true)
            ->whereHas('category', static fn (Builder $categoryQuery): Builder => $categoryQuery
                ->where('key', 'status')
                ->where('is_active', true));
    }
}
