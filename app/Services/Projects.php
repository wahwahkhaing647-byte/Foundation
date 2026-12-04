<?php
namespace App\Services;

use App\Contracts\ProjectInterface;
use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Projects extends Common
{
    public function __construct(
        private readonly ProjectInterface $projectRepository,
        private readonly MasterDataItems $masterDataItems
    ) {
        parent::__construct($projectRepository);
    }

    public function search(array $filters): LengthAwarePaginator
    {
        return $this->projectRepository->search($filters);
    }

    public function visibleOnPublicHome(): Collection
    {
        return $this->projectRepository->visibleOnPublicHome();
    }

    public function findPubliclyVisible(int $projectId): ?Project
    {
        return $this->projectRepository->findPubliclyVisible($projectId);
    }

    public function categoriesForFilter(): Collection
    {
        return $this->projectRepository->categoriesForFilter();
    }

    public function categoriesForForm(?int $projectId = null): Collection
    {
        return $this->projectRepository->categoriesForForm($projectId);
    }

    public function statusOptions(): Collection
    {
        return $this->masterDataItems->optionsForCategory('status');
    }

    public function availabilityOptions(): Collection
    {
        return $this->masterDataItems->optionsForCategory('status', ['active', 'inactive']);
    }

    public function canSelectCategory(int $categoryId, ?int $projectId = null): bool
    {
        return $this->projectRepository->canSelectCategory($categoryId, $projectId);
    }

    public function create(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $this->ensureCategorySelectable((int) ($data['category_id'] ?? 0));
            $data['project_code'] = (string) Str::ulid();
            $data['created_by']   = Auth::id();

            return parent::create($data);
        });
    }

    public function update(int $id, array $data): Model
    {
        return DB::transaction(function () use ($id, $data): Model {
            $project    = $this->findById($id);
            $categoryId = (int) ($data['category_id'] ?? $project->category_id);
            unset($data['project_code']);

            if (! $this->projectRepository->canSelectCategory($categoryId, $id, true)) {
                $this->throwInactiveCategoryError();
            }

            $data['category_id'] = $categoryId;

            return parent::update($id, $data);
        });
    }

    private function ensureCategorySelectable(int $categoryId): void
    {
        if (! $this->projectRepository->canSelectCategory($categoryId, lock: true)) {
            $this->throwInactiveCategoryError();
        }
    }

    private function throwInactiveCategoryError(): never
    {
        throw ValidationException::withMessages([
            'category_id' => 'Select an active category for this project.',
        ]);
    }
}
