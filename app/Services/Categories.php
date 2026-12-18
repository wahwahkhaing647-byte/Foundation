<?php
namespace App\Services;

use App\Contracts\CategoryInterface;
use App\Models\Category;
use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Categories extends Common
{
    public function __construct(
        private readonly CategoryInterface $categoryRepository,
        private readonly MasterDataItems $masterDataItems,
        private readonly ProjectFundTotals $fundTotals
    ) {
        parent::__construct($categoryRepository);
    }

    /**
     * Search and filter categories.
     */
    public function search(array $filters): LengthAwarePaginator
    {
        return $this->categoryRepository->search($filters);
    }

    public function getIndexData(): array
    {
        $statuses = $this->statusOptions();
        $statusesByKey = $statuses->keyBy('key');
        $categoryCountsByStatus = Category::query()
            ->selectRaw('status_id, COUNT(*) as aggregate')
            ->groupBy('status_id')
            ->pluck('aggregate', 'status_id');
        $user = request()->user();
        $canViewProjects = $user?->can('viewAny', Project::class) ?? false;
        $canViewFunds = $user?->can('view funds') || $user?->can('review assistance applications');
        $projectCountsByCategory = $canViewProjects
            ? Project::query()
                ->whereNotNull('category_id')
                ->selectRaw('category_id, COUNT(*) as aggregate')
                ->groupBy('category_id')
                ->pluck('aggregate', 'category_id')
            : collect();

        return [
            'statuses' => $statuses,
            'filters'  => [
                'search'    => request()->query('search'),
                'status_id' => request()->query('status_id'),
            ],
            'categoryStatusIds' => [
                'active' => $statusesByKey->get('active')?->id,
                'inactive' => $statusesByKey->get('inactive')?->id,
            ],
            'categoryStats' => [
                'total' => (int) $categoryCountsByStatus->sum(),
                'active' => (int) $categoryCountsByStatus->get($statusesByKey->get('active')?->id, 0),
                'archived' => (int) $categoryCountsByStatus->get($statusesByKey->get('inactive')?->id, 0),
                'projects' => $canViewProjects ? (int) $projectCountsByCategory->sum() : null,
                'covered_categories' => $canViewProjects ? $projectCountsByCategory->count() : null,
                'disbursed_funds' => $canViewFunds
                    ? $this->fundTotals->globalSummary()['paid_assistance']
                    : null,
            ],
            'canViewProjects' => $canViewProjects,
            'projectCountsByCategory' => $projectCountsByCategory,
        ];
    }

    public function exportCsv(array $filters): StreamedResponse
    {
        $query = $this->categoryRepository->exportQuery($filters);
        $canViewProjects = request()->user()?->can('viewAny', Project::class) ?? false;
        $safeCsvText = static fn (?string $value): string => $value !== null
            && preg_match('/^[=+\-@]/', $value) === 1
                ? "'".$value
                : ($value ?? '');

        return response()->streamDownload(static function () use ($query, $safeCsvText, $canViewProjects): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            $headers = ['Category', 'Description'];

            if ($canViewProjects) {
                $headers[] = 'Projects Linked';
            }

            fputcsv($output, [...$headers, 'Status', 'Created On']);

            $query->chunkById(500, static function ($categories) use ($output, $safeCsvText, $canViewProjects): void {
                foreach ($categories as $category) {
                    $row = [
                        $safeCsvText($category->name),
                        $safeCsvText($category->description),
                    ];

                    if ($canViewProjects) {
                        $row[] = $category->projects_count;
                    }

                    fputcsv($output, [
                        ...$row,
                        $safeCsvText($category->status?->label ?? $category->status?->value),
                        $category->created_at?->format('Y-m-d') ?? '',
                    ]);
                }
            });

            fclose($output);
        }, 'categories-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function statusOptions(): Collection
    {
        return $this->masterDataItems->optionsForCategory('category-status');
    }

    /**
     * Retrieve active categories for the public home page.
     */
    public function activeForPublicHome(): Collection
    {
        return $this->categoryRepository->activeForPublicHome();
    }
}
