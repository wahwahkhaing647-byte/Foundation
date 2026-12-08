<?php
namespace App\Services;

use App\Contracts\CategoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class Categories extends Common
{
    public function __construct(
        private readonly CategoryInterface $categoryRepository,
        private readonly MasterDataItems $masterDataItems
    ) {
        parent::__construct($categoryRepository);
    }

    /**
     * Search and filter categories.
     */
    public function search(array $filters): LengthAwarePaginator
    {
        return $this->categoryRepository->search($filters);
    }

    public function getIndexData(): array
    {
        return [
            'statuses' => $this->statusOptions(),
            'filters'  => [
                'search'    => request()->query('search'),
                'status_id' => request()->query('status_id'),
            ],
        ];
    }

    public function statusOptions(): Collection
    {
        return $this->masterDataItems->optionsForCategory('category-status');
    }

    /**
     * Retrieve active categories for the public home page.
     */
    public function activeForPublicHome(): Collection
    {
        return $this->categoryRepository->activeForPublicHome();
    }
}
