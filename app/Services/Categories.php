<?php
namespace App\Services;

use App\Contracts\CategoryInterface;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

class Categories extends Common
{
    public function __construct(
        private readonly CategoryInterface $categoryRepository
    ) {
        parent::__construct($categoryRepository);
    }

    public function findById(int $categoryId): Category
    {
        return $this->categoryRepository->findByIdWithProjectCount($categoryId);
    }

    public function getIndexData(): array
    {
        return [
            'statuses' => $this->categoryRepository->statusesForFilter(),
            'filters'  => [
                'search'    => request()->query('search'),
                'status_id' => request()->query('status_id'),
            ],
        ];
    }

    public function statusOptions(): Collection
    {
        return $this->categoryRepository->statusesForFilter();
    }

    public function activeForPublicHome(): Collection
    {
        return $this->categoryRepository->activeForPublicHome();
    }

    public function findActiveForPublicHome(int $categoryId): ?Category
    {
        return $this->categoryRepository->findActiveForPublicHome($categoryId);
    }
}
