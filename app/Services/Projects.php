<?php
namespace App\Services;

use App\Contracts\ProjectInterface;
use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class Projects extends Common
{
    public function __construct(
        private readonly ProjectInterface $projectRepository,
        private readonly CurrencyService $currency,
        private readonly Categories $categories
    ) {
        parent::__construct($projectRepository);
    }

    public function search(array $filters): LengthAwarePaginator
    {
        if (request()->routeIs('public.projects.index')) {
            return $this->projectRepository->publicSearch($filters);
        }

        return $this->projectRepository->search($filters);
    }

    public function allByRole(?string $role = null)
    {
        if (request()->routeIs('public.projects.index')) {
            return $this->projectRepository->publicSearch(request()->query());
        }

        return parent::allByRole($role);
    }

    public function getIndexData(): array
    {
        if (request()->routeIs('public.projects.index')) {
            $categories = $this->categories->activeForPublicHome();
            $requestedCategoryId = request()->query('category');
            $selectedCategoryId = is_scalar($requestedCategoryId)
                ? filter_var($requestedCategoryId, FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1],
                ])
                : false;

            if ($selectedCategoryId === false || ! $categories->contains('id', $selectedCategoryId)) {
                $selectedCategoryId = null;
            }

            return [
                'categories' => $categories,
                'selectedCategoryId' => $selectedCategoryId,
            ];
        }

        return [
            'categories' => $this->projectRepository->categoriesForFilter(),
            'statuses' => $this->projectRepository->statusesForFilter(),
            'filters' => [
                'search' => request()->query('search'),
                'category_id' => request()->query('category_id'),
                'status_id' => request()->query('status_id'),
            ],
        ];
    }

    public function getFormData(?Project $project = null): array
    {
        return [
            'categories' => $this->projectRepository->categoriesForForm($project?->id),
            'statuses' => $this->projectRepository->statusesForFilter(),
            'currency' => $this->currency,
        ];
    }

    public function visibleOnPublicHome(): Collection
    {
        return $this->projectRepository->visibleOnPublicHome();
    }

    public function findPubliclyVisible(int $projectId): ?Project
    {
        return $this->projectRepository->findPubliclyVisible($projectId);
    }

    public function canSelectCategory(
        int $categoryId,
        ?int $projectId = null,
        bool $lock = false
    ): bool {
        return $this->projectRepository->canSelectCategory(
            $categoryId,
            $projectId,
            $lock
        );
    }
}
