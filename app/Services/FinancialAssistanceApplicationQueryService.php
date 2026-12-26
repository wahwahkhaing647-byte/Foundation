<?php

namespace App\Services;

use App\Contracts\FinancialAssistanceApplicationInterface;
use App\Models\FinancialAssistanceApplication;
use App\Models\Project;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class FinancialAssistanceApplicationQueryService
{
    private const INDEX_APPLICATIONS_ATTRIBUTE = 'financial_assistance_applications.index_applications';

    public function __construct(
        private readonly FinancialAssistanceApplicationInterface $applications,
        private readonly Projects $projects,
        private readonly CurrencyService $currency,
        private readonly ProjectFundTotals $fundTotals
    ) {}

    public function allByRole(?string $role = null): LengthAwarePaginator
    {
        $isReviewRoute = $this->isReviewRoute();
        $user = request()->user();

        if ($isReviewRoute) {
            Gate::authorize('viewAll', FinancialAssistanceApplication::class);
        } else {
            abort_unless($user instanceof User, 401);
            if (AdminDashboardAccess::isStaffRole($user)) {
                abort(403);
            }
        }

        $applications = $isReviewRoute
            ? $this->applications->getReviewApplications()
            : $this->applications->getUserApplications($user);

        return $this->rememberIndexApplications($applications);
    }

    public function search(array $filters): LengthAwarePaginator
    {
        if ($this->isReviewRoute()) {
            Gate::authorize('viewAll', FinancialAssistanceApplication::class);

            return $this->rememberIndexApplications(
                $this->applications->getReviewApplications($this->validatedReviewFilters($filters))
            );
        }

        $user = request()->user();
        abort_unless($user instanceof User, 401);
        if (AdminDashboardAccess::isStaffRole($user)) {
            abort(403);
        }

        return $this->rememberIndexApplications($this->applications->getUserApplications($user));
    }

    public function indexData(): array
    {
        $isReviewRoute = $this->isReviewRoute();
        $filters = $this->validatedReviewFilters(request()->query());
        $reviewSummary = $isReviewRoute
            ? $this->applications->reviewApplicationsSummary()
            : null;
        $applications = request()->attributes->get(self::INDEX_APPLICATIONS_ATTRIBUTE);
        request()->attributes->remove(self::INDEX_APPLICATIONS_ATTRIBUTE);

        if (! $applications instanceof LengthAwarePaginator) {
            $applications = $isReviewRoute
                ? $this->applications->getReviewApplications($filters)
                : $this->allByRole();
        }

        if ($reviewSummary !== null) {
            $reviewSummary['approved'] = $this->fundTotals->fromCents(
                $this->fundTotals->approvedAssistanceCents()
            );
        }

        return [
            'applications' => $applications,
            'currency' => $this->currency,
            ...($isReviewRoute ? [
                'reviewSummary' => $reviewSummary,
                'reviewProjects' => $this->applications->projectsForReview(),
                'filters' => $filters,
            ] : []),
        ];
    }

    public function reviewExportQuery(array $filters): Builder
    {
        Gate::authorize('review assistance applications');

        return $this->applications
            ->reviewApplicationsExportQuery($this->validatedReviewFilters($filters));
    }

    public function formData(?Model $model = null): array
    {
        $project = $model instanceof FinancialAssistanceApplication
            ? $model->project
            : null;
        $routeProject = request()->route('project');

        if ($routeProject) {
            $project = $this->projectForApplication(
                $routeProject instanceof Project
                    ? $routeProject->getKey()
                    : (int) $routeProject
            );
        }

        $profileAddress = $this->applications->profileAddress(request()->user());

        return [
            ...($project ? ['project' => $project] : []),
            'currency' => $this->currency,
            'profileAddress' => $profileAddress,
            'homeAddressText' => $profileAddress
                ? collect([
                    $profileAddress->address_line_2,
                    $profileAddress->building_name,
                    $profileAddress->unit_number,
                    $profileAddress->address_line_1,
                    $profileAddress->street?->name,
                    $profileAddress->ward?->name,
                    $profileAddress->township?->name,
                    $profileAddress->district?->name,
                    $profileAddress->state?->name,
                    $profileAddress->country?->name,
                    $profileAddress->landmark,
                ])->filter()->unique()->implode(', ')
                : '',
            'hasAddressForApplication' => (bool) $profileAddress,
        ];
    }

    public function projectForApplication(int $id): Project
    {
        $project = $this->projects->findPubliclyVisible($id);

        abort_unless($project, 404);
        abort_unless($project->isApplicationOpen(), 403, 'Applications are not open for this project.');
        abort_if(
            $this->fundTotals->availableBalanceCents($project) <= 0,
            403,
            'This project currently has no available funds for new applications.'
        );

        return $project;
    }

    /**
     * @return array{search?: string, status?: string, project_id?: int}
     */
    private function validatedReviewFilters(array $filters): array
    {
        $reviewFilters = [];
        $search = trim((string) ($filters['search'] ?? ''));
        $status = (string) ($filters['status'] ?? '');
        $projectId = filter_var($filters['project_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($search !== '') {
            $reviewFilters['search'] = mb_substr($search, 0, 100);
        }

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $reviewFilters['status'] = $status;
        }

        if ($projectId !== false && $projectId !== null) {
            $reviewFilters['project_id'] = $projectId;
        }

        return $reviewFilters;
    }

    private function isReviewRoute(): bool
    {
        return request()->routeIs(
            'financial-assistance-applications.review',
            'role.financial-assistance-applications.review'
        );
    }

    private function rememberIndexApplications(LengthAwarePaginator $applications): LengthAwarePaginator
    {
        request()->attributes->set(self::INDEX_APPLICATIONS_ATTRIBUTE, $applications);

        return $applications;
    }
}
