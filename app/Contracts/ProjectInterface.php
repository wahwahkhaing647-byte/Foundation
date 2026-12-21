<?php
namespace App\Contracts;

use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ProjectInterface extends BaseInterface
{
    public function search(array $filters): LengthAwarePaginator;

    public function publicSearch(array $filters): LengthAwarePaginator;

    public function visibleOnPublicHome(): Collection;

    public function findPubliclyVisible(int $projectId): ?Project;

    public function categoriesForFilter(): Collection;
    public function statusesForFilter(): Collection;

    public function categoriesForForm(?int $projectId = null): Collection;

    public function canSelectCategory(
        int $categoryId,
        ?int $projectId = null,
        bool $lock = false
    ): bool;

}
