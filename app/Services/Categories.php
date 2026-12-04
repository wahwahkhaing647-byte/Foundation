<?php
namespace App\Services;

use App\Contracts\CategoryInterface;
use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class Categories extends Common
{
    public function __construct(
        private readonly CategoryInterface $categoryRepository,
        private readonly MasterDataItems $masterDataItems
    )
    {
        parent::__construct($categoryRepository);
    }

    public function search(array $filters): LengthAwarePaginator
    {
        return $this->categoryRepository->search($filters);
    }

    public function visibleOnPublicHome(): Collection
    {
        return $this->categoryRepository->visibleOnPublicHome();
    }

    public function categoriesWithPublicProjects(): Collection
    {
        return $this->categoryRepository->categoriesWithPublicProjects();
    }

    public function findPubliclyVisible(int $categoryId): ?Category
    {
        return $this->categoryRepository->findPubliclyVisible($categoryId);
    }

    public function statusOptions(): Collection
    {
        return $this->masterDataItems->optionsForCategory('status', ['active', 'inactive']);
    }

    public function create(array $data): Model
    {
        $data['created_by'] = Auth::id();

        return parent::create($data);
    }

    public function delete(int $id): bool
    {
        $category = $this->findById($id);

        if ($category->projects()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'This category cannot be deleted because it has associated projects.',
            ]);
        }

        return parent::delete($id);
    }
}
