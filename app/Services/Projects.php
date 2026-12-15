<?php
namespace App\Services;

use App\Contracts\ProjectInterface;
use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class Projects extends Common
{
    public function __construct(
        private readonly ProjectInterface $projectRepository,
        private readonly CurrencyService $currency,
        private readonly Categories $categories,
        private readonly ActivityLogService $activityLogs
    ) {
        parent::__construct($projectRepository);
    }

    public function create(array $data): Project
    {
        $image = Arr::pull($data, 'image');
        Arr::pull($data, 'journal');
        $relations = $this->extractRelations($data);
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($data, $image, $relations, &$storedPaths): Project {
                $project = $this->projectRepository->create($data);

                if ($image instanceof UploadedFile) {
                    $this->storeProjectImage($project, $image, $storedPaths);
                }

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
            $this->deleteStoredFiles($storedPaths);
            throw $exception;
        }
    }

    public function update(int $id, array $data): Project
    {
        $image = Arr::pull($data, 'image');
        $relations = $this->extractRelations($data);
        $storedPaths = [];
        $previousPath = null;

        try {
            return DB::transaction(function () use (
                $id,
                $data,
                $image,
                $relations,
                &$storedPaths,
                &$previousPath
            ): Project {
                $project = $this->projectRepository->findById($id);
                $previousPath = $image instanceof UploadedFile
                    ? $project->media()->first()?->url
                    : null;
                $project = $this->projectRepository->update($id, $data);

                if ($image instanceof UploadedFile) {
                    $this->storeProjectImage($project, $image, $storedPaths);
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
                    DB::afterCommit(fn () => $this->deleteStoredFiles([$previousPath]));
                }

                return $project;
            });
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($storedPaths);
            throw $exception;
        }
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

    private function storeProjectImage(Project $project, UploadedFile $image, array &$storedPaths): void
    {
        $path = $image->store('uploads', 'private');

        if (! $path) {
            throw new RuntimeException('The project image could not be stored.');
        }

        $storedPaths[] = $path;
        $attributes = [
            'url' => $path,
            'original_filename' => $image->getClientOriginalName(),
            'mime_type' => $image->getMimeType() ?? 'application/octet-stream',
            'size' => $image->getSize() ?? 0,
            'uploaded_at' => now(),
        ];
        $media = $project->media()->first();

        if ($media === null) {
            $project->media()->create($attributes);

            return;
        }

        $media->update($attributes);
    }

    private function deleteStoredFiles(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        try {
            if (! Storage::disk('private')->delete($paths)) {
                report(new RuntimeException(
                    'Project image cleanup could not be completed.'
                ));
            }
        } catch (Throwable $cleanupException) {
            report($cleanupException);
        }
    }
}
