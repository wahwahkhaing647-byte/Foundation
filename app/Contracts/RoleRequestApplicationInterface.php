<?php
namespace App\Contracts;

use App\Models\RoleRequestApplication;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface RoleRequestApplicationInterface extends BaseInterface
{
    public function transaction(\Closure $callback): mixed;

    public function hasPendingApplication(User $user): bool;

    public function findForUpdate(int $applicationId): RoleRequestApplication;

    public function statusId(string $key): int;

    public function getUserApplications(User $user): LengthAwarePaginator;

    public function getPendingApplications(): LengthAwarePaginator;
}
