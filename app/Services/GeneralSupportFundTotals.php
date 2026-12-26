<?php

namespace App\Services;

use App\Contracts\DonationPaymentInterface;
use App\Contracts\OperatingExpenseInterface;
use Carbon\CarbonInterface;

class GeneralSupportFundTotals
{
    public function __construct(
        private readonly DonationPaymentInterface $payments,
        private readonly OperatingExpenseInterface $expenses
    ) {}

    /** @return array{general_support_income: string, paid_operating_expenses: string, general_support_balance: string} */
    public function summary(?CarbonInterface $fromDate = null, ?CarbonInterface $toDate = null): array
    {
        $incomeCents = $this->toCents($this->payments->generalSupportDonationIncome($fromDate, $toDate));
        $expenseCents = $this->expenses->paidTotalCents($fromDate, $toDate);

        return [
            'general_support_income' => $this->fromCents($incomeCents),
            'paid_operating_expenses' => $this->fromCents($expenseCents),
            'general_support_balance' => $this->fromCents($incomeCents - $expenseCents),
        ];
    }

    /**
     * @return array{general_support_income: string, paid_operating_expenses: string, general_support_balance: string, available_to_approve: string, general_support_balance_cents: int, available_to_approve_cents: int}
     */
    public function currentBalances(): array
    {
        $summary = $this->summary();
        $balanceCents = $this->toCents($summary['general_support_balance']);
        $availableCents = $balanceCents - $this->expenses->approvedUnpaidTotalCents();

        return [
            ...$summary,
            'available_to_approve' => $this->fromCents($availableCents),
            'general_support_balance_cents' => $balanceCents,
            'available_to_approve_cents' => $availableCents,
        ];
    }

    private function toCents(int|float|string|null $amount): int
    {
        return (int) round((float) ($amount ?? 0) * 100);
    }

    private function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
