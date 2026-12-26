<?php

namespace App\Contracts;

use App\Models\OperatingExpensePayment;

interface OperatingExpensePaymentInterface extends BaseInterface
{
    public function createForExpense(int $expenseId, array $attributes): OperatingExpensePayment;
    public function hasPayment(int $expenseId): bool;
}
