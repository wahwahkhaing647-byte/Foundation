<?php

namespace App\Services;

use App\Contracts\DonationPaymentInterface;
use App\Contracts\FinancialAssistanceApplicationInterface;
use App\Models\Project;
use Illuminate\Support\Collection;

class ProjectFundTotals
{
    public function __construct(
        private readonly DonationPaymentInterface $payments,
        private readonly FinancialAssistanceApplicationInterface $applications,
        private readonly GeneralSupportFundTotals $generalSupport
    ) {}

    public function summary(Project $project): array
    {
        $incomeCents = $this->toCents($this->payments->verifiedDonationIncome((int) $project->getKey()));
        $pendingIncomeCents = $this->toCents($this->payments->pendingDonationPayments((int) $project->getKey()));
        $approvedCents = $this->toCents($this->applications->approvedAmountForProject((int) $project->getKey()));
        $paidCents = $this->toCents($this->applications->paidApprovedAmountForProject((int) $project->getKey()));
        $awaitingPaymentCents = $approvedCents - $paidCents;
        $goalCents = $this->toCents($project->target_fund_amount);
        $fundBalanceCents = $incomeCents - $paidCents;
        $availableCents = $incomeCents - $approvedCents;

        return [
            'goal' => $this->fromCents($goalCents),
            'income' => $this->fromCents($incomeCents),
            'target_reached' => $this->hasReachedTarget($goalCents, $incomeCents),
            'pending_donations' => $this->fromCents($pendingIncomeCents),
            'pending_assistance' => $this->fromCents($this->toCents(
                $this->applications->pendingRequestedAmountForProject((int) $project->getKey())
            )),
            'approved_assistance' => $this->fromCents($approvedCents),
            'paid_assistance' => $this->fromCents($paidCents),
            'awaiting_payment' => $this->fromCents($awaitingPaymentCents),
            'fund_balance' => $this->fromCents($fundBalanceCents),
            'available_balance' => $this->fromCents($availableCents),
            'progress' => $goalCents > 0
                ? min(100, max(0, ($incomeCents / $goalCents) * 100))
                : 0,
        ];
    }

    public function targetReached(Project $project): bool
    {
        return $this->hasReachedTarget(
            $this->toCents($project->target_fund_amount),
            $this->toCents($this->payments->verifiedDonationIncome((int) $project->getKey()))
        );
    }

    /**
     * @param  Collection<int, Project>  $projects
     * @return Collection<int, bool>
     */
    public function targetReachedByProjects(Collection $projects): Collection
    {
        if ($projects->isEmpty()) {
            return collect();
        }

        $incomeByProject = $this->payments
            ->verifiedDonationIncomeByProjectIds(
                $projects->map(static fn (Project $project): int => (int) $project->getKey())->all()
            )
            ->keyBy('project_id');

        return $projects->mapWithKeys(fn (Project $project): array => [
            (int) $project->getKey() => $this->hasReachedTarget(
                $this->toCents($project->target_fund_amount),
                $this->toCents($incomeByProject->get($project->getKey())?->income)
            ),
        ]);
    }

    private function hasReachedTarget(int $goalCents, int $incomeCents): bool
    {
        return $goalCents <= 0 || $incomeCents >= $goalCents;
    }

    public function globalSummary(): array
    {
        $incomeCents = $this->toCents($this->payments->verifiedDonationIncome());
        $pendingIncomeCents = $this->toCents($this->payments->pendingDonationPayments());
        $approvedCents = $this->approvedAssistanceCents();
        $paidCents = $this->toCents($this->applications->paidApprovedAmountAcrossProjects());

        return [
            ...$this->generalSupport->summary(),
            'gross_donations' => $this->fromCents($this->toCents(
                $this->payments->verifiedGrossDonationIncome()
            )),
            'income' => $this->fromCents($incomeCents),
            'pending_donations' => $this->fromCents($pendingIncomeCents),
            'paid_assistance' => $this->fromCents($paidCents),
            'approved_assistance' => $this->fromCents($approvedCents),
            'awaiting_payment' => $this->fromCents($approvedCents - $paidCents),
            'fund_balance' => $this->fromCents($incomeCents - $paidCents),
            'available_balance' => $this->fromCents($incomeCents - $approvedCents),
        ];
    }

    public function assistanceSummary(array $filters = []): array
    {
        $approvedCents = $this->toCents(
            $this->applications->approvedAmountAcrossProjects($filters)
        );
        $paidCents = $this->toCents(
            $this->applications->paidApprovedAmountAcrossProjects($filters)
        );

        return [
            'approved_assistance' => $this->fromCents($approvedCents),
            'paid_assistance' => $this->fromCents($paidCents),
            'awaiting_payment' => $this->fromCents($approvedCents - $paidCents),
        ];
    }

    public function approvedAssistanceCents(): int
    {
        return $this->toCents($this->applications->approvedAmountAcrossProjects());
    }

    /**
     * @param  array<int, int>  $projectIds
     * @return Collection<int, array{approved_assistance: string, paid_assistance: string}>
     */
    public function assistanceAmountsByProjectIds(array $projectIds, array $filters = []): Collection
    {
        $projectIds = array_values(array_unique(array_map('intval', $projectIds)));
        $amounts = collect();

        foreach (array_chunk($projectIds, 500) as $projectIdChunk) {
            $approvedByProject = $this->applications
                ->approvedAmountsByProjectIds($projectIdChunk, $filters)
                ->keyBy('project_id');
            $paidByProject = $this->applications
                ->paidApprovedAmountsByProjectIds($projectIdChunk, $filters)
                ->keyBy('project_id');
            $chunkProjectIds = $approvedByProject->keys()
                ->merge($paidByProject->keys())
                ->unique();

            foreach ($chunkProjectIds as $projectId) {
                $amounts->put((int) $projectId, [
                    'approved_assistance' => $this->fromCents($this->toCents(
                        $approvedByProject->get($projectId)?->approved_amount
                    )),
                    'paid_assistance' => $this->fromCents($this->toCents(
                        $paidByProject->get($projectId)?->paid_amount
                    )),
                ]);
            }
        }

        return $amounts;
    }

    /**
     * @param  array<int, int>  $projectIds
     * @return Collection<int, array{income: string, approved_assistance: string, paid_assistance: string, reserved_assistance: string, available_balance: string}>
     */
    public function financialSummariesByProjectIds(array $projectIds): Collection
    {
        $projectIds = array_values(array_unique(array_map('intval', $projectIds)));
        $summaries = collect();

        foreach (array_chunk($projectIds, 500) as $projectIdChunk) {
            $incomeByProject = $this->payments
                ->verifiedDonationIncomeByProjectIds($projectIdChunk)
                ->keyBy('project_id');
            $assistanceAmounts = $this->assistanceAmountsByProjectIds($projectIdChunk);
            $chunkProjectIds = $incomeByProject->keys()
                ->merge($assistanceAmounts->keys())
                ->unique();

            foreach ($chunkProjectIds as $projectId) {
                $income = $this->fromCents($this->toCents(
                    $incomeByProject->get($projectId)?->income
                ));
                $projectAssistance = $assistanceAmounts->get($projectId, [
                    'approved_assistance' => '0.00',
                    'paid_assistance' => '0.00',
                ]);
                $approved = $projectAssistance['approved_assistance'];
                $paid = $projectAssistance['paid_assistance'];

                $summaries->put((int) $projectId, [
                    'income' => $income,
                    'approved_assistance' => $approved,
                    'paid_assistance' => $paid,
                    'reserved_assistance' => $this->fromCents(
                        $this->toCents($approved) - $this->toCents($paid)
                    ),
                    'available_balance' => $this->fromCents(
                        $this->toCents($income) - $this->toCents($approved)
                    ),
                ]);
            }
        }

        return $summaries;
    }

    public function availableBalanceCents(Project $project): int
    {
        $receivedCents = $this->toCents(
            $this->payments->verifiedDonationIncome((int) $project->getKey())
        );
        $approvedCents = $this->toCents(
            $this->applications->approvedAmountForProject((int) $project->getKey())
        );

        return $receivedCents - $approvedCents;
    }

    public function approvalAvailableBalanceCents(
        Project $project,
        int $currentPendingRequestedCents = 0,
        bool $currentRequestIsCounted = true
    ): int {
        $pendingCents = $this->toCents(
            $this->applications->pendingRequestedAmountForProject((int) $project->getKey())
        );
        $otherPendingCents = max(
            0,
            $pendingCents - ($currentRequestIsCounted ? $currentPendingRequestedCents : 0)
        );

        return $this->availableBalanceCents($project) - $otherPendingCents;
    }

    public function toCents(int|float|string|null $amount): int
    {
        return (int) round((float) ($amount ?? 0) * 100);
    }

    public function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absoluteCents = abs($cents);

        return $sign.intdiv($absoluteCents, 100).'.'.str_pad((string) ($absoluteCents % 100), 2, '0', STR_PAD_LEFT);
    }
}
