<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class DonationAllocationCalculator
{
    /**
     * @return array{general_support_amount: string, project_fund_amount: string}
     */
    public function calculate(string $paymentAmount, int $percentage): array
    {
        if ($percentage < 10 || $percentage > 100) {
            throw ValidationException::withMessages([
                'payment' => 'The General Support allocation setting is invalid.',
            ]);
        }

        $paymentCents = $this->toCents($paymentAmount);
        $generalSupportCents = intdiv(($paymentCents * $percentage) + 50, 100);

        return [
            'general_support_amount' => $this->fromCents($generalSupportCents),
            'project_fund_amount' => $this->fromCents($paymentCents - $generalSupportCents),
        ];
    }

    private function toCents(string $amount): int
    {
        if (preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $amount, $matches) !== 1) {
            throw new \InvalidArgumentException('Donation payment amount has an invalid monetary format.');
        }

        return ((int) $matches[1] * 100)
            + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    private function fromCents(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
