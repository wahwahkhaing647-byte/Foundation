<?php

namespace App\Services;

use App\Contracts\DonationPaymentInterface;
use Carbon\CarbonImmutable;

class GeneralSupportIncome
{
    public function __construct(
        private readonly DonationPaymentInterface $payments,
        private readonly GeneralSupportFundTotals $totals
    ) {}

    public function indexData(array $filters): array
    {
        $from = filled($filters['from'] ?? null)
            ? CarbonImmutable::parse($filters['from'])->startOfDay()
            : null;
        $to = filled($filters['to'] ?? null)
            ? CarbonImmutable::parse($filters['to'])->endOfDay()
            : null;

        return [
            'payments' => $this->payments->generalSupportPaymentsBetween($from, $to),
            'summary' => $this->totals->summary($from, $to),
            'filters' => ['from' => $filters['from'] ?? '', 'to' => $filters['to'] ?? ''],
        ];
    }
}
