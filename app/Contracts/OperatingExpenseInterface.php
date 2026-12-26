<?php

namespace App\Contracts;

use App\Models\OperatingExpense;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OperatingExpenseInterface extends BaseInterface
{
    public function search(array $filters): LengthAwarePaginator;

    public function findForUpdate(int $id): OperatingExpense;

    public function findForReview(int $id): OperatingExpense;

    public function removeSupportingDocuments(OperatingExpense $expense, array $documentIds): array;

    public function statusId(string $key): int;

    public function categoryId(string $key): int;

    public function categoryOptions();

    public function summary(): array;

    public function paidTotalCents(?CarbonInterface $fromDate = null, ?CarbonInterface $toDate = null): int;

    public function approvedUnpaidTotalCents(): int;

    public function lockFundWorkflow(): void;
}
