<?php

namespace App\Repositories;

use App\Contracts\ReportInterface;
use App\Models\Category;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationReview;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataItem;
use App\Models\Project;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

class ReportRepository implements ReportInterface
{
    public function hasFinancialRecords(): bool
    {
        return Donation::query()->exists()
            || FinancialAssistanceApplication::query()->exists();
    }

    public function financialReportDetails(array $filters): array
    {
        $today = CarbonImmutable::today();
        $fromDate = filled($filters['from_date'] ?? null)
            ? CarbonImmutable::parse($filters['from_date'])->startOfDay()
            : null;
        $toDate = filled($filters['to_date'] ?? null)
            ? CarbonImmutable::parse($filters['to_date'])->endOfDay()
            : null;

        $activity = $this->financialActivity($fromDate, $toDate);

        return [
            'monthly_trend' => $this->monthlyFinancialTrend($today),
            ...$activity,
        ];
    }

    private function monthlyFinancialTrend(CarbonImmutable $today): Collection
    {
        $trendStart = $today->startOfMonth()->subMonths(3);
        $trendEnd = $today->endOfDay();
        $monthlyTotals = [];

        for ($offset = 3; $offset >= 0; $offset--) {
            $month = $today->startOfMonth()->subMonths($offset);
            $monthlyTotals[$month->format('Y-m')] = [
                'label' => $month->format('M'),
                'income_cents' => 0,
                'outflow_cents' => 0,
            ];
        }

        $trendDonations = $this->verifiedDonationsBetween($trendStart, $trendEnd)->get();
        $trendApplications = $this->paidAssistanceBetween($trendStart, $trendEnd)->get();

        foreach ($trendDonations as $donation) {
            $payment = $donation->payments->first();
            $verifiedAt = $payment?->verified_at;
            $monthKey = $verifiedAt?->format('Y-m');

            if ($monthKey !== null && isset($monthlyTotals[$monthKey])) {
                $monthlyTotals[$monthKey]['income_cents'] += $this->financialAmountToCents($donation->amount);
            }
        }

        foreach ($trendApplications as $application) {
            $monthKey = $application->disbursed_at?->format('Y-m');

            if ($monthKey !== null && isset($monthlyTotals[$monthKey])) {
                $monthlyTotals[$monthKey]['outflow_cents'] += $this->financialAmountToCents($application->approved_amount);
            }
        }

        $monthlyTrend = collect($monthlyTotals)
            ->map(static function (array $month): array {
                return [
                    'label' => $month['label'],
                    'income' => $month['income_cents'] / 100,
                    'outflow' => $month['outflow_cents'] / 100,
                ];
            })
            ->values();

        return $monthlyTrend;
    }

    private function financialActivity(?CarbonImmutable $fromDate, ?CarbonImmutable $toDate): array
    {
        $donations = $this->verifiedDonationsBetween($fromDate, $toDate)->get();
        $applications = $this->paidAssistanceBetween($fromDate, $toDate)->get();

        return [
            'outflow_by_category' => $this->financialOutflowByCategory($applications),
            'recent_transactions' => $this->financialTransactions($donations, $applications),
        ];
    }

    private function financialOutflowByCategory(Collection $applications): Collection
    {
        $categoryAmounts = [];

        foreach ($applications as $application) {
            $amountCents = $this->financialAmountToCents($application->approved_amount);
            $categoryName = $application->project?->category?->name ?? 'Uncategorized';
            $categoryAmounts[$categoryName] = ($categoryAmounts[$categoryName] ?? 0) + $amountCents;
        }

        $totalCategoryOutflow = array_sum($categoryAmounts);

        return collect($categoryAmounts)
            ->map(static fn (int $amountCents, string $name): array => [
                'name' => $name,
                'amount' => $amountCents / 100,
                'percent' => $totalCategoryOutflow > 0
                    ? round($amountCents / $totalCategoryOutflow * 100, 1)
                    : 0,
            ])
            ->sortByDesc('amount')
            ->take(5)
            ->values();
    }

    private function financialTransactions(Collection $donations, Collection $applications): Collection
    {
        $transactions = [];

        foreach ($donations as $donation) {
            $payment = $donation->payments->first();

            if ($payment?->verified_at === null) {
                continue;
            }

            $transactions[] = [
                'date' => $payment->verified_at,
                'project' => $donation->project?->name ?? 'General Fund',
                'type' => 'Donation Received (Income)',
                'amount' => (float) $donation->amount,
                'method' => $payment->method_label,
                'status' => 'Verified',
                'direction' => 'income',
            ];
        }

        foreach ($applications as $application) {
            $amountCents = $this->financialAmountToCents($application->approved_amount);
            $transactions[] = [
                'date' => $application->disbursed_at,
                'project' => $application->project?->name ?? 'General Fund',
                'type' => 'Disbursement (Outflow)',
                'amount' => $amountCents / 100,
                'method' => filled($application->payment_method) ? $application->payment_method : '—',
                'status' => 'Completed (Paid)',
                'direction' => 'outflow',
            ];
        }

        return collect($transactions)
            ->sortByDesc('date')
            ->take(8)
            ->values();
    }

    private function verifiedDonationsBetween(?CarbonImmutable $fromDate, ?CarbonImmutable $toDate): Builder
    {
        $receivedPaymentFilter = function (Builder|Relation $query) use ($fromDate, $toDate): void {
            $this->constrainReceivedPayments($query, $fromDate, $toDate);
        };

        return Donation::query()
            ->whereHas('payments', $receivedPaymentFilter)
            ->with([
                'payments' => function (Builder|Relation $query) use ($fromDate, $toDate): void {
                    $this->constrainReceivedPayments($query, $fromDate, $toDate);
                    $query->orderBy('verified_at')->orderBy('id');
                },
                'project:id,name,category_id',
                'project.category:id,name',
            ]);
    }

    private function constrainReceivedPayments(
        Builder|Relation $query,
        ?CarbonImmutable $fromDate,
        ?CarbonImmutable $toDate
    ): void {
        $query->whereHas('status', static fn (Builder $status): Builder => $status
            ->where('key', 'received')
            ->whereHas('category', static fn (Builder $category): Builder => $category
                ->where('key', 'payment-status')));

        if ($fromDate !== null) {
            $query->where('verified_at', '>=', $fromDate);
        }

        if ($toDate !== null) {
            $query->where('verified_at', '<=', $toDate);
        }

    }

    private function paidAssistanceBetween(?CarbonImmutable $fromDate, ?CarbonImmutable $toDate): Builder
    {
        $query = FinancialAssistanceApplication::query()
            ->whereNotNull('disbursed_at')
            ->whereNotNull('approved_amount')
            ->whereHas('status', static fn (Builder $status): Builder => $status
                ->where('key', 'approved')
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'financial-assistance-application-status')))
            ->with([
                'project:id,name,category_id',
                'project.category:id,name',
            ]);

        if ($fromDate !== null) {
            $query->where('disbursed_at', '>=', $fromDate);
        }

        if ($toDate !== null) {
            $query->where('disbursed_at', '<=', $toDate);
        }

        return $query;
    }

    private function financialAmountToCents(int|float|string|null $amount): int
    {
        return (int) round((float) ($amount ?? 0) * 100);
    }

    public function donationSummary(array $filters): array
    {
        $donations = Donation::query();
        $this->applyDateRange($donations, 'donations.donated_at', $filters);

        $verifiedDonations = $this->verifiedDonationQuery($filters);
        $pendingPayments = $this->paymentQueryForStatuses(['submitted', 'awaiting_collection']);
        $this->applyDateRange($pendingPayments, 'donation_payments.created_at', $filters);
        $rejectedPayments = $this->rejectedPaymentQuery($filters);

        return [
            'total_donations' => $donations->count(),
            'total_donation_amount' => $donations->sum('amount'),
            'verified_donations' => $verifiedDonations->count(),
            'verified_donation_amount' => $verifiedDonations->sum('donations.amount'),
            'pending_payments' => $pendingPayments->count(),
            'pending_payment_amount' => $pendingPayments->sum('donation_payments.amount'),
            'rejected_payments' => $rejectedPayments->count(),
            'rejected_payment_amount' => $rejectedPayments->sum('donation_payments.amount'),
        ];
    }

    public function donationsByPaymentMethod(array $filters): Collection
    {
        $verifiedPaymentIds = $this->paymentQueryForStatuses(['received'])
            ->select('donation_payments.donation_id')
            ->selectRaw('MIN(donation_payments.id) as id')
            ->when(
                $this->hasDateFilters($filters),
                fn (Builder $query): Builder => $this->applyDateRange(
                    $query,
                    'donation_payments.verified_at',
                    $filters
                )
            )
            ->groupBy('donation_payments.donation_id');

        return Donation::query()
            ->joinSub($verifiedPaymentIds, 'verified_payment_ids', static function ($join): void {
                $join->on('verified_payment_ids.donation_id', '=', 'donations.id');
            })
            ->join('donation_payments as received_payment', 'received_payment.id', '=', 'verified_payment_ids.id')
            ->selectRaw(
                'received_payment.method as method, COUNT(donations.id) as donation_count, SUM(donations.amount) as verified_amount'
            )
            ->groupBy('received_payment.method')
            ->orderBy('received_payment.method')
            ->get();
    }

    public function donationsByProject(array $filters): Collection
    {
        $donationTotals = Donation::query()
            ->select('donations.project_id')
            ->selectRaw('COUNT(donations.id) as donation_count, SUM(donations.amount) as donation_amount');
        $this->applyDateRange($donationTotals, 'donations.donated_at', $filters);
        $donationTotals->groupBy('donations.project_id');

        $verifiedTotals = $this->verifiedDonationQuery($filters)
            ->select('donations.project_id')
            ->selectRaw('COUNT(donations.id) as verified_count, SUM(donations.amount) as verified_amount')
            ->groupBy('donations.project_id');

        return Project::query()
            ->leftJoinSub($donationTotals, 'donation_totals', static function ($join): void {
                $join->on('donation_totals.project_id', '=', 'projects.id');
            })
            ->leftJoinSub($verifiedTotals, 'verified_totals', static function ($join): void {
                $join->on('verified_totals.project_id', '=', 'projects.id');
            })
            ->where(static fn (Builder $query): Builder => $query
                ->whereNotNull('donation_totals.donation_count')
                ->orWhereNotNull('verified_totals.verified_count'))
            ->select([
                'projects.id',
                'projects.name',
            ])
            ->selectRaw(
                'COALESCE(donation_totals.donation_count, 0) as donation_count, '.
                'COALESCE(donation_totals.donation_amount, 0) as donation_amount, '.
                'COALESCE(verified_totals.verified_count, 0) as verified_count, '.
                'COALESCE(verified_totals.verified_amount, 0) as verified_amount'
            )
            ->orderByDesc('donation_amount')
            ->orderBy('projects.name')
            ->get();
    }

    public function assistanceApplicationsByStatus(array $filters): Collection
    {
        $applicationCounts = FinancialAssistanceApplication::query()
            ->whereHas('status', static fn (Builder $status): Builder => $status
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'financial-assistance-application-status')))
            ->select('status_id')
            ->selectRaw('COUNT(financial_assistance_applications.id) as application_count');
        $this->applyAssistanceDateRange($applicationCounts, $filters);
        $applicationCounts->groupBy('status_id');

        return MasterDataItem::query()
            ->whereHas('category', static fn (Builder $category): Builder => $category
                ->where('key', 'financial-assistance-application-status'))
            ->leftJoinSub($applicationCounts, 'application_counts', static function ($join): void {
                $join->on('application_counts.status_id', '=', 'master_data_items.id');
            })
            ->select([
                'master_data_items.key',
                'master_data_items.label',
                'master_data_items.value',
            ])
            ->selectRaw('COALESCE(application_counts.application_count, 0) as application_count')
            ->orderBy('master_data_items.sort_order')
            ->orderBy('master_data_items.id')
            ->get();
    }

    public function approvedApplicationPaymentCounts(array $filters): array
    {
        $approvedApplications = $this->assistanceApplicationsForStatus('approved', $filters);

        return [
            'paid_count' => (clone $approvedApplications)->whereNotNull('disbursed_at')->count(),
            'unpaid_count' => (clone $approvedApplications)->whereNull('disbursed_at')->count(),
        ];
    }

    public function uniqueAssistanceBeneficiaryCount(array $filters): int
    {
        $applications = FinancialAssistanceApplication::query()
            ->whereHas('status', static fn (Builder $status): Builder => $status
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'financial-assistance-application-status')));
        $this->applyAssistanceDateRange($applications, $filters);

        return $applications->distinct()->count('user_id');
    }

    public function assistanceApplicationsByProject(array $filters): Collection
    {
        $applications = FinancialAssistanceApplication::query()
            ->join('projects', 'projects.id', '=', 'financial_assistance_applications.project_id')
            ->join('master_data_items as application_status', 'application_status.id', '=', 'financial_assistance_applications.status_id')
            ->join('master_data_categories as status_category', 'status_category.id', '=', 'application_status.master_data_category_id')
            ->where('status_category.key', 'financial-assistance-application-status');
        $this->applyAssistanceDateRange($applications, $filters);

        return $applications
            ->select([
                'projects.id',
                'projects.name',
            ])
            ->selectRaw(
                'COUNT(financial_assistance_applications.id) as application_count, '.
                'COUNT(DISTINCT financial_assistance_applications.user_id) as beneficiary_count, '.
                'SUM(CASE WHEN application_status.key = ? THEN 1 ELSE 0 END) as approved_count, '.
                'SUM(CASE WHEN application_status.key = ? THEN 1 ELSE 0 END) as pending_count, '.
                'SUM(CASE WHEN application_status.key = ? THEN 1 ELSE 0 END) as rejected_count, '.
                'COALESCE(SUM(CASE WHEN application_status.key = ? THEN financial_assistance_applications.approved_amount ELSE 0 END), 0) as approved_amount, '.
                'COALESCE(SUM(CASE WHEN application_status.key = ? AND financial_assistance_applications.disbursed_at IS NOT NULL THEN financial_assistance_applications.approved_amount ELSE 0 END), 0) as paid_amount, '.
                'SUM(CASE WHEN application_status.key = ? AND financial_assistance_applications.disbursed_at IS NOT NULL THEN 1 ELSE 0 END) as paid_count',
                ['approved', 'pending', 'rejected', 'approved', 'approved', 'approved']
            )
            ->groupBy('projects.id', 'projects.name')
            ->orderByDesc('application_count')
            ->orderBy('projects.name')
            ->get();
    }

    public function projectsForReport(array $filters): LengthAwarePaginator
    {
        return $this->projectReportResultsQuery($filters)
            ->paginate(config('pagination.default'))
            ->withQueryString();
    }

    public function projectsForReportExport(array $filters): Collection
    {
        return $this->projectReportResultsQuery($filters)->get();
    }

    private function projectReportResultsQuery(array $filters): Builder
    {
        return $this->projectReportQuery($filters)
            ->select(['projects.id', 'projects.name', 'projects.category_id', 'projects.status_id'])
            ->with([
                'category:id,name',
                'status' => static fn ($status) => $status
                    ->select(['id', 'master_data_category_id', 'key', 'value', 'label'])
                    ->with('category:id,key,name'),
            ])
            ->withCount([
                'financialAssistanceApplications as assistance_applications_count' => fn (Builder $applications): Builder => $this
                    ->applyApplicationStatusConstraint($applications),
                'financialAssistanceApplications as approved_applications_count' => fn (Builder $applications): Builder => $this
                    ->applyApplicationStatusConstraint($applications, 'approved'),
            ])
            ->orderBy('projects.name')
            ->orderBy('projects.id');
    }

    public function projectIdsForReport(array $filters): Collection
    {
        return $this->projectReportQuery($filters)
            ->pluck('projects.id')
            ->map(static fn (int|string $projectId): int => (int) $projectId);
    }

    public function projectReportSummary(array $filters): array
    {
        $filteredProjectIds = $this->projectReportQuery($filters)
            ->select('projects.id');
        $applicationCounts = $this->applyApplicationStatusConstraint(
            FinancialAssistanceApplication::query()
                ->whereIn('project_id', $filteredProjectIds)
        )
            ->select('project_id')
            ->selectRaw('COUNT(*) as application_count')
            ->groupBy('project_id');

        $summary = $this->projectReportQuery($filters)
            ->leftJoin('master_data_items as project_status', 'project_status.id', '=', 'projects.status_id')
            ->leftJoin('master_data_categories as status_category', 'status_category.id', '=', 'project_status.master_data_category_id')
            ->leftJoinSub($applicationCounts, 'application_counts', static function ($join): void {
                $join->on('application_counts.project_id', '=', 'projects.id');
            })
            ->selectRaw(
                'COUNT(projects.id) as total_projects, '.
                'SUM(CASE WHEN status_category.key = ? AND project_status.key = ? THEN 1 ELSE 0 END) as active_projects, '.
                'SUM(CASE WHEN status_category.key = ? AND project_status.key = ? THEN 1 ELSE 0 END) as pending_projects, '.
                'SUM(CASE WHEN status_category.key = ? AND project_status.key = ? THEN 1 ELSE 0 END) as completed_projects, '.
                'COALESCE(SUM(COALESCE(application_counts.application_count, 0)), 0) as assistance_applications',
                ['project-status', 'active', 'project-status', 'pending', 'project-status', 'completed']
            )
            ->first();

        return [
            'total_projects' => (int) ($summary?->total_projects ?? 0),
            'active_projects' => (int) ($summary?->active_projects ?? 0),
            'pending_projects' => (int) ($summary?->pending_projects ?? 0),
            'completed_projects' => (int) ($summary?->completed_projects ?? 0),
            'assistance_applications' => (int) ($summary?->assistance_applications ?? 0),
        ];
    }

    public function projectReportFilterOptions(): array
    {
        return [
            'projects' => Project::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'categories' => Category::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'statuses' => MasterDataItem::query()
                ->where('is_active', true)
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'project-status')
                    ->where('is_active', true))
                ->orderBy('sort_order')
                ->orderBy('value')
                ->get(['id', 'key', 'value', 'label']),
            'has_completed_status' => MasterDataItem::query()
                ->where('key', 'completed')
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'project-status'))
                ->exists(),
        ];
    }

    private function verifiedDonationQuery(array $filters): Builder
    {
        return Donation::query()
            ->whereHas('payments', function (Builder $query) use ($filters): void {
                $this->filterPaymentStatuses($query, ['received']);

                if ($this->hasDateFilters($filters)) {
                    $this->applyDateRange($query, 'donation_payments.verified_at', $filters);
                }
            });
    }

    private function paymentQueryForStatuses(array $statuses): Builder
    {
        $query = DonationPayment::query();
        $this->filterPaymentStatuses($query, $statuses);

        return $query;
    }

    private function rejectedPaymentQuery(array $filters): Builder
    {
        $query = $this->paymentQueryForStatuses(['rejected']);

        if ($this->hasDateFilters($filters)) {
            $query->whereHas('donation.reviews', function (Builder $review) use ($filters): void {
                $review->whereColumn('donation_reviews.donation_payment_id', 'donation_payments.id')
                    ->where('decision', DonationReview::DECISION_REJECTED);
                $this->applyDateRange($review, 'donation_reviews.reviewed_at', $filters);
            });
        }

        return $query;
    }

    private function filterPaymentStatuses(Builder $query, array $statuses): void
    {
        $query->whereHas('status', static fn (Builder $status): Builder => $status
            ->whereIn('key', $statuses)
            ->whereHas('category', static fn (Builder $category): Builder => $category
                ->where('key', 'payment-status')));
    }

    private function applyDateRange(Builder $query, string $column, array $filters): Builder
    {
        if (filled($filters['from_date'] ?? null)) {
            $query->whereDate($column, '>=', $filters['from_date']);
        }

        if (filled($filters['to_date'] ?? null)) {
            $query->whereDate($column, '<=', $filters['to_date']);
        }

        return $query;
    }

    private function hasDateFilters(array $filters): bool
    {
        return filled($filters['from_date'] ?? null)
            || filled($filters['to_date'] ?? null);
    }

    private function assistanceApplicationsForStatus(string $statusKey, array $filters): Builder
    {
        $applications = FinancialAssistanceApplication::query()
            ->whereHas('status', static fn (Builder $status): Builder => $status
                ->where('key', $statusKey)
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'financial-assistance-application-status')));
        $this->applyAssistanceDateRange($applications, $filters);

        return $applications;
    }

    private function applyAssistanceDateRange(Builder $query, array $filters): void
    {
        if (filled($filters['from_date'] ?? null)) {
            $query->whereDate('financial_assistance_applications.created_at', '>=', $filters['from_date']);
        }

        if (filled($filters['to_date'] ?? null)) {
            $query->whereDate('financial_assistance_applications.created_at', '<=', $filters['to_date']);
        }
    }

    private function applyApplicationStatusConstraint(Builder $query, ?string $statusKey = null): Builder
    {
        return $query->whereHas('status', static function (Builder $status) use ($statusKey): void {
            $status->whereHas('category', static fn (Builder $category): Builder => $category
                ->where('key', 'financial-assistance-application-status'));

            if ($statusKey !== null) {
                $status->where('key', $statusKey);
            }
        });
    }

    private function projectReportQuery(array $filters): Builder
    {
        $query = Project::query();

        foreach (['project_id' => 'projects.id', 'category_id' => 'projects.category_id', 'status_id' => 'projects.status_id'] as $filter => $column) {
            if (filled($filters[$filter] ?? null)) {
                $query->where($column, $filters[$filter]);
            }
        }

        return $query;
    }
}
