<?php

namespace Tests\Unit\Services;

use App\Services\DonationAllocationCalculator;
use PHPUnit\Framework\TestCase;

class DonationAllocationCalculatorTest extends TestCase
{
    public function test_ten_percent_allocation_uses_payment_amount_and_exact_remainder(): void
    {
        $allocation = (new DonationAllocationCalculator)->calculate('100000.00', 10);

        $this->assertSame('10000.00', $allocation['general_support_amount']);
        $this->assertSame('90000.00', $allocation['project_fund_amount']);
    }

    public function test_one_hundred_percent_allocation_assigns_full_amount_to_general_support(): void
    {
        $allocation = (new DonationAllocationCalculator)->calculate('100000.00', 100);

        $this->assertSame('100000.00', $allocation['general_support_amount']);
        $this->assertSame('0.00', $allocation['project_fund_amount']);
    }

    public function test_rounding_is_to_nearest_minor_unit_and_project_fund_receives_remainder(): void
    {
        $allocation = (new DonationAllocationCalculator)->calculate('10000.05', 10);

        $this->assertSame('1000.01', $allocation['general_support_amount']);
        $this->assertSame('9000.04', $allocation['project_fund_amount']);
        $this->assertSame(1000005, $this->toCents($allocation['general_support_amount'])
            + $this->toCents($allocation['project_fund_amount']));
    }

    private function toCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}
