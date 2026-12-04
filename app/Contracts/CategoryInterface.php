<?php
namespace App\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use App\Models\Category;

interface CategoryInterface extends BaseInterface
{
    public function search(array $filters): LengthAwarePaginator;

    public function visibleOnPublicHome(): Collection;

    public function categoriesWithPublicProjects(): Collection;

    public function findPubliclyVisible(int $categoryId): ?Category;
}
