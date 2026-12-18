<?php
namespace App\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Donation;

interface DonationInterface extends BaseInterface
{
    public function search(array $filters): LengthAwarePaginator;
    public function exportQuery(array $filters): Builder;
    public function indexSummary(): array;
    public function forUser(int $userId): LengthAwarePaginator;
    public function statusId(string $key): int;
    public function findForUpdate(int $id): Donation;
    public function findForReview(int $id): Donation;
}
