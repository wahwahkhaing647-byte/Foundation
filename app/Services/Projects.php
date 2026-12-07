<?php
namespace App\Services;

use App\Contracts\ProjectInterface;
use App\Models\Project;
use Illuminate\Database\Eloquent\Collection;

class Projects extends Common
{
    public function __construct(
        private readonly ProjectInterface $projectRepository
    ) {
        parent::__construct($projectRepository);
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
