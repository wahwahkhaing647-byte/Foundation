<?php

namespace App\Services;

use App\Contracts\DonationPaymentInterface;
use App\Contracts\FinancialAssistanceApplicationInterface;
use App\Models\Project;

class ProjectFundTotals
{
    public function __construct(
        private readonly DonationPaymentInterface $payments,
        private readonly FinancialAssistanceApplicationInterface $applications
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

    public function globalSummary(): array
    {
        $incomeCents = $this->toCents($this->payments->verifiedDonationIncome());
        $pendingIncomeCents = $this->toCents($this->payments->pendingDonationPayments());
        $approvedCents = $this->toCents($this->applications->approvedAmountAcrossProjects());
        $paidCents = $this->toCents($this->applications->paidApprovedAmountAcrossProjects());

        return [
            'income' => $this->fromCents($incomeCents),
            'pending_donations' => $this->fromCents($pendingIncomeCents),
            'paid_assistance' => $this->fromCents($paidCents),
            'approved_assistance' => $this->fromCents($approvedCents),
            'awaiting_payment' => $this->fromCents($approvedCents - $paidCents),
            'fund_balance' => $this->fromCents($incomeCents - $paidCents),
            'available_balance' => $this->fromCents($incomeCents - $approvedCents),
        ];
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
