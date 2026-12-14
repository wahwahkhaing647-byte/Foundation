<?php
namespace App\Contracts;

use App\Models\FinancialAssistanceApplication;
use App\Models\Address;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface FinancialAssistanceApplicationInterface extends BaseInterface
{
    public function getUserApplications(User $user): LengthAwarePaginator;

    public function getReviewApplications(): LengthAwarePaginator;
    public function profileAddress(User $user): ?Address;
    public function lockUser(int $userId): void;

    public function lockProject(int $projectId): Project;

    public function hasUnresolvedApplication(int $userId, int $projectId): bool;

    public function findForUpdate(int $id): FinancialAssistanceApplication;

    public function statusId(string $key): int;

    public function isPending(FinancialAssistanceApplication $application): bool;

    public function approvedAmountForProject(int $projectId): int|float|string;

    public function paidApprovedAmountForProject(int $projectId): int|float|string;

    public function approvedAmountAcrossProjects(): int|float|string;

    public function paidApprovedAmountAcrossProjects(): int|float|string;

    public function pendingRequestedAmountForProject(int $projectId): int|float|string;
}
