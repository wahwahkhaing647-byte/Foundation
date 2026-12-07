<?php
namespace App\Contracts;

use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CategoryInterface extends BaseInterface
{
    public function search(array $filters): LengthAwarePaginator;

    public function findByIdWithProjectCount(int $categoryId): Category;

    public function statusesForFilter(): Collection;

    public function activeForPublicHome(): Collection;

    public function findActiveForPublicHome(int $categoryId): ?Category;
}
