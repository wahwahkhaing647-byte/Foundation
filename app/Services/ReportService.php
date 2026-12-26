<?php

namespace App\Services;

use App\Contracts\ReportInterface;
use App\Models\DonationPayment;
use App\Models\Project;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ReportService
{
    public function __construct(
        private readonly ReportInterface $reports,
        private readonly ProjectFundTotals $fundTotals,
        private readonly GeneralSupportFundTotals $generalSupport
    ) {}

    public function financial(array $filters): array
    {
        $summary = $this->fundTotals->globalSummary();
        $financialDetails = $this->reports->financialReportDetails($filters);
        $fromDate = filled($filters['from_date'] ?? null)
            ? CarbonImmutable::parse($filters['from_date'])->startOfDay()
            : null;
        $toDate = filled($filters['to_date'] ?? null)
            ? CarbonImmutable::parse($filters['to_date'])->endOfDay()
            : null;
        $financialDetails['general_support_summary'] = $this->generalSupport->summary($fromDate, $toDate);

        return [
            'summary' => $summary,
            'hasFinancialRecords' => $this->reports->hasFinancialRecords(),
            'filters' => $filters,
            'financialDetails' => $financialDetails,
        ];
    }

    public function donations(array $filters): array
    {
        $summary = $this->reports->donationSummary($filters);
        $methodStats = $this->reports->donationsByPaymentMethod($filters)->keyBy('method');
        $largestMethodAmount = (float) $methodStats->max(
            static fn (object $method): float => (float) $method->verified_amount
        );

        $paymentMethods = collect(DonationPayment::METHODS)
            ->map(function (string $label, string $method) use ($methodStats, $largestMethodAmount): array {
                $stats = $methodStats->get($method);
                $amount = $stats?->verified_amount ?? 0;

                return [
                    'method' => $method,
                    'label' => $label,
                    'donation_count' => (int) ($stats?->donation_count ?? 0),
                    'verified_amount' => $amount,
                    'bar_percent' => $largestMethodAmount > 0
                        ? round((float) $amount / $largestMethodAmount * 100, 1)
                        : 0,
                ];
            })
            ->values();

        return [
            'filters' => $filters,
            'summary' => $summary,
            'paymentMethods' => $paymentMethods,
            'projects' => $this->reports->donationsByProject($filters),
            'hasDonationRecords' => $summary['total_donations'] > 0
                || $summary['verified_donations'] > 0
                || $summary['pending_payments'] > 0
                || $summary['rejected_payments'] > 0,
        ];
    }

    public function assistance(array $filters): array
    {
        $statusCounts = $this->reports->assistanceApplicationsByStatus($filters);
        $countsByKey = $statusCounts->keyBy('key');
        $paymentCounts = $this->reports->approvedApplicationPaymentCounts($filters);
        $amounts = $this->fundTotals->assistanceSummary($filters);
        $totalApplications = (int) $statusCounts->sum('application_count');

        $statuses = $statusCounts
            ->map(function (object $status) use ($totalApplications, $amounts): array {
                $count = (int) $status->application_count;

                return [
                    'key' => $status->key,
                    'label' => $status->label ?: $status->value ?: str($status->key)->headline()->toString(),
                    'application_count' => $count,
                    'bar_percent' => $totalApplications > 0
                        ? round($count / $totalApplications * 100, 1)
                        : 0,
                    'approved_amount' => $status->key === 'approved'
                        ? $amounts['approved_assistance']
                        : 0,
                ];
            })
            ->values();

        $projects = $this->reports->assistanceApplicationsByProject($filters);
        $amountsByProject = $this->fundTotals->assistanceAmountsByProjectIds(
            $projects->pluck('id')->map(static fn ($id): int => (int) $id)->all(),
            $filters
        );
        $projectStats = $projects
            ->map(static function (object $project) use ($amountsByProject): array {
                $applicationCount = (int) $project->application_count;
                $amounts = $amountsByProject->get((int) $project->id, [
                    'approved_assistance' => '0.00',
                    'paid_assistance' => '0.00',
                ]);
                $approvedAmount = (float) $amounts['approved_assistance'];
                $paidAmount = (float) $amounts['paid_assistance'];

                return [
                    'name' => $project->name,
                    'application_count' => $applicationCount,
                    'beneficiary_count' => (int) $project->beneficiary_count,
                    'approved_count' => (int) $project->approved_count,
                    'pending_count' => (int) $project->pending_count,
                    'rejected_count' => (int) $project->rejected_count,
                    'paid_count' => (int) $project->paid_count,
                    'approved_amount' => $approvedAmount,
                    'paid_amount' => $paidAmount,
                    'disbursement_percent' => $approvedAmount > 0
                        ? round(min(100, $paidAmount / $approvedAmount * 100), 1)
                        : 0,
                ];
            })
            ->values();

        return [
            'filters' => $filters,
            'summary' => [
                'total_applications' => $totalApplications,
                'pending_applications' => (int) ($countsByKey->get('pending')?->application_count ?? 0),
                'approved_applications' => (int) ($countsByKey->get('approved')?->application_count ?? 0),
                'rejected_applications' => (int) ($countsByKey->get('rejected')?->application_count ?? 0),
                'approved_amount' => $amounts['approved_assistance'],
                'paid_assistance' => $amounts['paid_assistance'],
                'unique_beneficiaries' => $this->reports->uniqueAssistanceBeneficiaryCount($filters),
                'paid_approved_applications' => $paymentCounts['paid_count'],
                'unpaid_approved_applications' => $paymentCounts['unpaid_count'],
                'paid_disbursement_percent' => (float) $amounts['approved_assistance'] > 0
                    ? round(min(
                        100,
                        (float) $amounts['paid_assistance'] / (float) $amounts['approved_assistance'] * 100
                    ), 1)
                    : 0,
            ],
            'statuses' => $statuses,
            'projects' => $projectStats,
            'hasApplications' => $totalApplications > 0,
        ];
    }

    public function projects(array $filters): array
    {
        $data = $this->projectReportData($filters, $this->reports->projectsForReport($filters));

        return [
            ...$data,
            'filterOptions' => $this->reports->projectReportFilterOptions(),
        ];
    }

    public function projectsForExport(array $filters): array
    {
        return $this->projectReportData($filters, $this->reports->projectsForReportExport($filters));
    }

    private function projectReportData(array $filters, Collection|LengthAwarePaginator $projects): array
    {
        $projectSummary = $this->reports->projectReportSummary($filters);
        $projectIds = $this->reports->projectIdsForReport($filters)->all();
        $fundSummaries = $this->fundTotals->financialSummariesByProjectIds($projectIds);
        $totalDonationCents = 0;
        $totalApprovedCents = 0;

        foreach ($fundSummaries as $fundSummary) {
            $totalDonationCents += $this->fundTotals->toCents($fundSummary['income']);
            $totalApprovedCents += $this->fundTotals->toCents($fundSummary['approved_assistance']);
        }

        $mapProject = function (Project $project) use ($fundSummaries): array {
            $fundSummary = $fundSummaries->get((int) $project->getKey(), [
                'income' => '0.00',
                'approved_assistance' => '0.00',
            ]);
            $statusIsProjectStatus = $project->status?->category?->key === 'project-status';

            return [
                'name' => $project->name,
                'category' => $project->category?->name ?? 'Uncategorized',
                'status' => $project->status?->label
                    ?: $project->status?->value
                    ?: $project->status?->key
                    ?: 'Unknown',
                'status_key' => $statusIsProjectStatus ? $project->status?->key : null,
                'donation_received' => $fundSummary['income'],
                'assistance_applications' => (int) $project->assistance_applications_count,
                'approved_applications' => (int) $project->approved_applications_count,
                'approved_assistance' => $fundSummary['approved_assistance'],
            ];
        };

        if ($projects instanceof LengthAwarePaginator) {
            $projects->setCollection($projects->getCollection()->map($mapProject));
        } else {
            $projects = $projects->map($mapProject);
        }

        return [
            'filters' => $filters,
            'summary' => [
                'total_projects' => $projectSummary['total_projects'],
                'active_projects' => $projectSummary['active_projects'],
                'pending_projects' => $projectSummary['pending_projects'],
                'completed_projects' => $projectSummary['completed_projects'],
                'donations_received' => $this->fundTotals->fromCents($totalDonationCents),
                'assistance_applications' => $projectSummary['assistance_applications'],
                'approved_assistance' => $this->fundTotals->fromCents($totalApprovedCents),
            ],
            'projects' => $projects,
            'hasProjects' => $projectSummary['total_projects'] > 0,
        ];
    }
}
