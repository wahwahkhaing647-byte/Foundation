<?php

namespace App\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ReportInterface
{
    public function hasFinancialRecords(): bool;

    /**
     * @param array{from_date?: string, to_date?: string} $filters
     * @return array{
     *     monthly_trend: Collection<int, array{label: string, income: float, outflow: float}>,
     *     outflow_by_category: Collection<int, array{name: string, amount: float, percent: float}>,
     *     recent_transactions: Collection<int, array{date: \Illuminate\Support\Carbon, project: string, type: string, amount: float, method: string, status: string, direction: string}>
     * }
     */
    public function financialReportDetails(array $filters): array;

    /**
     * @param array{from_date?: string, to_date?: string} $filters
     * @return array{
     *     total_donations: int,
     *     total_donation_amount: int|float|string,
     *     verified_donations: int,
     *     verified_donation_amount: int|float|string,
     *     pending_payments: int,
     *     pending_payment_amount: int|float|string,
     *     rejected_payments: int,
     *     rejected_payment_amount: int|float|string
     * }
     */
    public function donationSummary(array $filters): array;

    /**
     * @param array{from_date?: string, to_date?: string} $filters
     * @return Collection<int, object{method: string, donation_count: int, verified_amount: int|float|string}>
     */
    public function donationsByPaymentMethod(array $filters): Collection;

    /**
     * @param array{from_date?: string, to_date?: string} $filters
     * @return Collection<int, object{
     *     id: int,
     *     name: string,
     *     donation_count: int,
     *     donation_amount: int|float|string,
     *     verified_count: int,
     *     verified_amount: int|float|string
     * }>
     */
    public function donationsByProject(array $filters): Collection;

    /**
     * @param array{from_date?: string, to_date?: string} $filters
     * @return Collection<int, object{key: string, label: string, value: string, application_count: int}>
     */
    public function assistanceApplicationsByStatus(array $filters): Collection;

    /**
     * @param array{from_date?: string, to_date?: string} $filters
     * @return array{paid_count: int, unpaid_count: int}
     */
    public function approvedApplicationPaymentCounts(array $filters): array;

    /**
     * @param array{from_date?: string, to_date?: string} $filters
     */
    public function uniqueAssistanceBeneficiaryCount(array $filters): int;

    /**
     * @param array{from_date?: string, to_date?: string} $filters
     * @return Collection<int, object{
     *     id: int,
     *     name: string,
     *     application_count: int,
     *     beneficiary_count: int,
     *     approved_count: int,
     *     pending_count: int,
     *     rejected_count: int,
     *     paid_count: int,
     *     approved_amount: int|float|string,
     *     paid_amount: int|float|string
     * }>
     */
    public function assistanceApplicationsByProject(array $filters): Collection;

    /**
     * @param array{project_id?: int|string, category_id?: int|string, status_id?: int|string} $filters
     */
    public function projectsForReport(array $filters): LengthAwarePaginator;

    /**
     * @param array{project_id?: int|string, category_id?: int|string, status_id?: int|string} $filters
     * @return Collection<int, \App\Models\Project>
     */
    public function projectsForReportExport(array $filters): Collection;

    /**
     * @param array{project_id?: int|string, category_id?: int|string, status_id?: int|string} $filters
     * @return Collection<int, int>
     */
    public function projectIdsForReport(array $filters): Collection;

    /**
     * @param array{project_id?: int|string, category_id?: int|string, status_id?: int|string} $filters
     * @return array{
     *     total_projects: int,
     *     active_projects: int,
     *     completed_projects: int,
     *     assistance_applications: int
     * }
     */
    public function projectReportSummary(array $filters): array;

    /**
     * @return array{
     *     projects: Collection,
     *     categories: Collection,
     *     statuses: Collection,
     *     has_completed_status: bool
     * }
     */
    public function projectReportFilterOptions(): array;
}
