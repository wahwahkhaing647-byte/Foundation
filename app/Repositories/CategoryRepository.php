<?php
namespace App\Repositories;

use App\Contracts\CategoryInterface;
use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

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
        return $this->publicCategoriesQuery()
            ->withCount([
                'projects as active_projects_count' => fn (Builder $query): Builder => $query
                    ->whereHas('status', $this->activeStatusConstraint()),
            ])
            ->get();
    }

    public function categoriesWithPublicProjects(): Collection
    {
        $activeStatusConstraint = $this->activeStatusConstraint();

        return $this->publicCategoriesQuery()
            ->with([
                'projects' => static function (HasMany $projects) use ($activeStatusConstraint): void {
                    $projects
                        ->with([
                            'category:id,name',
                            'status:id,key,value,label,master_data_category_id',
                            'donationAvailability:id,key,value,label',
                            'applicationAvailability:id,key,value,label',
                            'media' => static function (MorphMany $media): void {
                                $media
                                    ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/webp'])
                                    ->select(['id', 'mediable_id', 'mediable_type', 'url', 'original_filename', 'mime_type']);
                            },
                        ])
                        ->whereHas('status', $activeStatusConstraint)
                        ->orderByDesc('created_at')
                        ->orderByDesc('id');
                },
            ])
            ->withCount([
                'projects as active_projects_count' => fn (Builder $query): Builder => $query
                    ->whereHas('status', $activeStatusConstraint),
            ])
            ->get();
    }

    public function findPubliclyVisible(int $categoryId): ?Category
    {
        return $this->publicCategoriesQuery()
            ->whereKey($categoryId)
            ->first();
    }

    private function publicCategoriesQuery(): Builder
    {
        $activeStatusConstraint = $this->activeStatusConstraint();

        return Category::query()
            ->with([
                'status:id,key,value,label,master_data_category_id',
                'status.category:id,key,is_active',
                'media' => static function (MorphMany $media): void {
                    $media
                        ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/webp'])
                        ->select(['id', 'mediable_id', 'mediable_type', 'url', 'original_filename', 'mime_type']);
                },
            ])
            ->whereHas('status', $activeStatusConstraint)
            ->orderBy('name');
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
