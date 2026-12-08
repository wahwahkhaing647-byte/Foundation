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
        private readonly CurrencyService $currency
    ) {
        parent::__construct($projectRepository);
    }

    public function search(array $filters): LengthAwarePaginator
    {
        return $this->projectRepository->search($filters);
    }

    public function getIndexData(): array
    {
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
