<?php
namespace App\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ProjectInterface extends BaseInterface
{
    public function search(array $filters): LengthAwarePaginator;

    public function visibleOnPublicHome(): Collection;

    public function categoriesForFilter(): Collection;

    public function categoriesForForm(?int $projectId = null): Collection;

    public function canSelectCategory(int $categoryId, ?int $projectId = null, bool $lock = false): bool;
}
