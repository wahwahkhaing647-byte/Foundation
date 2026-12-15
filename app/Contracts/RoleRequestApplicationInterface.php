<?php
namespace App\Contracts;

use App\Models\RoleRequestApplication;
use App\Models\RoleApplicationDetail;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface RoleRequestApplicationInterface extends BaseInterface
{
    public function transaction(\Closure $callback): mixed;

    public function hasPendingApplication(User $user): bool;

    public function findForUpdate(int $applicationId): RoleRequestApplication;

    public function statusId(string $key): int;

    public function requestedRoleId(string $name): ?int;

    public function getRequestableRoles(): Collection;

    public function createDetail(
        RoleRequestApplication $application,
        array $data
    ): RoleApplicationDetail;

    public function getUserApplications(User $user): LengthAwarePaginator;

    public function getPendingApplications(): LengthAwarePaginator;

    public function getApplicationsForReview(): LengthAwarePaginator;
}
