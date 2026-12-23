<?php

namespace App\Contracts;

use App\Models\AssistanceDisbursement;
use App\Models\FinancialAssistanceApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AssistanceDisbursementInterface extends BaseInterface
{
    public function getDisbursements(array $filters = []): LengthAwarePaginator;

    /**
     * @return array{awaiting_count: int, paid_count: int}
     */
    public function disbursementSummary(): array;

    public function findForDisbursement(int $id): FinancialAssistanceApplication;

    public function lockForApplication(
        FinancialAssistanceApplication $application
    ): ?AssistanceDisbursement;
}
