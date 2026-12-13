<?php
namespace App\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Models\Donation;

interface DonationInterface extends BaseInterface
{
    public function search(array $filters): LengthAwarePaginator;
    public function forUser(int $userId): LengthAwarePaginator;
    public function statusId(string $key): int;
    public function findForUpdate(int $id): Donation;
    public function findForReview(int $id): Donation;
    public function receivedAmountForProject(int $projectId): int|float|string;
    public function pendingAmountForProject(int $projectId): int|float|string;
}
