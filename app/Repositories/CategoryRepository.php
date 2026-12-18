<?php
namespace App\Repositories;

use App\Contracts\CategoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CategoryRepository extends BaseRepository implements CategoryInterface
{
    public function __construct()
    {
        parent::__construct('Category');
    }

    /**
     * Search and filter categories.
     */
    public function search(array $filters): LengthAwarePaginator
    {
        $query = $this->model->newQuery();

        $this->applyDefaultSelects($query);

        $this->applyFilters($query, $filters);

        return $query
            ->orderByDesc('categories.created_at')
            ->orderByDesc('categories.id')
            ->paginate(5)
            ->withQueryString();
    }

    public function exportQuery(array $filters): Builder
    {
        $query = $this->model->newQuery()
            ->with('status')
            ->withCount('projects');

        $this->applyFilters($query, $filters);

        return $query->orderBy('categories.id');
    }

    /**
     * Retrieve active categories for the public home page.
     */
    public function activeForPublicHome(): Collection
    {
        $query = $this->model->newQuery();

        $this->applyDefaultSelects($query);

        return $query
            ->whereHas('status', static function (Builder $query): void {
                $query->where('key', 'active')
                    ->where('is_active', true)
                    ->whereHas('category', static function (Builder $categoryQuery): void {
                        $categoryQuery
                            ->where('key', 'category-status')
                            ->where('is_active', true);
                    });
            })
            ->orderBy('name')
            ->get();
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);

            $query->where(function (Builder $query) use ($search): void {
                $query->where('categories.name', 'like', "%{$search}%")
                    ->orWhere('categories.description', 'like', "%{$search}%");

                if (ctype_digit($search)) {
                    $query->orWhere('categories.id', (int) $search);
                }
            });
        }

        if (filled($filters['status_id'] ?? null)) {
            $query->where('categories.status_id', $filters['status_id']);
        }
    }
}
