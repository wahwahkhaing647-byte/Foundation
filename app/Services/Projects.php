<?php
namespace App\Services;

use App\Contracts\ProjectInterface;
use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class Projects extends Common
{
    public function __construct(
        private readonly ProjectInterface $projectRepository,
        private readonly CurrencyService $currency,
        private readonly Categories $categories,
        private readonly ActivityLogService $activityLogs,
        private readonly ProjectFundTotals $fundTotals
    ) {
        parent::__construct($projectRepository);
    }

    public function create(array $data): Project
    {
        $images = $this->normalizeProjectImages(Arr::pull($data, 'image'));
        Arr::pull($data, 'journal');
        $relations = $this->extractRelations($data);
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($data, $images, $relations, &$storedPaths): Project {
                $project = $this->projectRepository->create($data);
                $this->saveMedia($project, $images, $storedPaths);

                $this->syncRelations($project, $relations);
                $this->activityLogs->record(
                    'Created',
                    'Project',
                    'Project created.',
                    $project,
                    ['amount' => $project->target_fund_amount]
                );

                return $project;
            });
        } catch (Throwable $exception) {
            $this->deleteUnreferencedMediaFiles($storedPaths);
            throw $exception;
        }
    }

    public function update(int $id, array $data): Project
    {
        $images = $this->normalizeProjectImages(Arr::pull($data, 'image'));
        $relations = $this->extractRelations($data);
        $storedPaths = [];
        $previousPath = null;

        try {
            return DB::transaction(function () use (
                $id,
                $data,
                $images,
                $relations,
                &$storedPaths,
                &$previousPath
            ): Project {
                $project = $this->projectRepository->findById($id);
                $mediaToReplace = $images !== []
                    ? $project->media()->where('mime_type', 'like', 'image/%')->first()
                    : null;
                $previousPath = $mediaToReplace?->url;
                $project = $this->projectRepository->update($id, $data);

                foreach ($images as $index => $image) {
                    if ($index === 0 && $mediaToReplace !== null) {
                        $previousPath = $this->updateMedia(
                            $project,
                            $image,
                            $mediaToReplace,
                            $storedPaths,
                            false
                        );

                        continue;
                    }

                    $this->saveMedia($project, [$image], $storedPaths);
                }

                $this->syncRelations($project, $relations);
                $this->activityLogs->record(
                    'Updated',
                    'Project',
                    'Project updated.',
                    $project,
                    ['amount' => $project->target_fund_amount]
                );

                if ($previousPath !== null) {
                    DB::afterCommit(fn () => $this->deleteUnreferencedMediaFiles([$previousPath]));
                }

                return $project;
            });
        } catch (Throwable $exception) {
            $this->deleteUnreferencedMediaFiles($storedPaths);
            throw $exception;
        }
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $project = $this->projectRepository->findById($id);
            $paths = $project->media()->pluck('url')->all();

            if (! $this->projectRepository->delete($id)) {
                return false;
            }

            $project->media()->delete();
            DB::afterCommit(fn () => $this->deleteUnreferencedMediaFiles($paths));

            return true;
        });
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

        $categories = $this->projectRepository->categoriesForFilter();
        $statuses = $this->projectRepository->statusesForFilter();
        $statusIds = $statuses->pluck('id', 'key');
        $activeProjects = Project::query()
            ->whereHas('status', static fn (Builder $status): Builder => $status
                ->where('key', 'active')
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'project-status')))
            ->count();
        $pendingProjects = Project::query()
            ->whereHas('status', static fn (Builder $status): Builder => $status
                ->where('key', 'pending')
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'project-status')))
            ->count();
        $projectCount = Project::query()->count();
        $canViewFunds = request()->user()?->can('view funds')
            || request()->user()?->can('review assistance applications');
        $financialSummary = $canViewFunds ? $this->fundTotals->globalSummary() : null;

        return [
            'categories' => $categories,
            'statuses' => $statuses,
            'filters' => [
                'search' => request()->query('search'),
                'category_id' => request()->query('category_id'),
                'status_id' => request()->query('status_id'),
            ],
            'projectStatusIds' => [
                'active' => $statusIds->get('active'),
                'pending' => $statusIds->get('pending'),
            ],
            'projectStats' => [
                'total' => $projectCount,
                'active' => $activeProjects,
                'pending' => $pendingProjects,
                'category_count' => $categories->count(),
                'target_funds' => (float) Project::query()->sum('target_fund_amount'),
                'paid_assistance' => $financialSummary['paid_assistance'] ?? null,
                'income' => $financialSummary['income'] ?? null,
            ],
            'canViewFunds' => (bool) $canViewFunds,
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

    /**
     * @return list<UploadedFile>
     */
    private function normalizeProjectImages(mixed $images): array
    {
        if ($images === null) {
            return [];
        }

        $images = is_array($images) ? array_values($images) : [$images];

        foreach ($images as $image) {
            if (! $image instanceof UploadedFile) {
                throw new InvalidArgumentException('Project images must be uploaded files.');
            }
        }

        return $images;
    }

}
