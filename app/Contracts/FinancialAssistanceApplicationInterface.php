<?php
namespace App\Contracts;

use App\Models\FinancialAssistanceApplication;
use App\Models\Address;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface FinancialAssistanceApplicationInterface extends BaseInterface
{
    public function getUserApplications(User $user): LengthAwarePaginator;

    public function getReviewApplications(array $filters = []): LengthAwarePaginator;

    public function reviewApplicationsExportQuery(array $filters = []): Builder;

    /**
     * @return array{total: int, requested: float, approved_count: int, pending_count: int, rejected_count: int}
     */
    public function reviewApplicationsSummary(): array;

    public function projectsForReview(): Collection;
    public function profileAddress(User $user): ?Address;
    public function lockUser(int $userId): void;

    public function lockProject(int $projectId): Project;

    public function hasUnresolvedApplication(int $userId, int $projectId): bool;

    public function findForUpdate(int $id): FinancialAssistanceApplication;

    public function statusId(string $key): int;

    public function approvedAmountForProject(int $projectId): int|float|string;

    /**
     * @return Collection<int, object{project_id: int, approved_amount: int|float|string}>
     */
    public function approvedAmountsByProjectIds(array $projectIds, array $filters = []): Collection;

    /**
     * @return Collection<int, object{project_id: int, paid_amount: int|float|string}>
     */
    public function paidApprovedAmountsByProjectIds(array $projectIds, array $filters = []): Collection;

    public function paidApprovedAmountForProject(int $projectId): int|float|string;

    public function approvedAmountAcrossProjects(array $filters = []): int|float|string;

    public function paidApprovedAmountAcrossProjects(array $filters = []): int|float|string;

    public function pendingRequestedAmountForProject(int $projectId): int|float|string;

}
