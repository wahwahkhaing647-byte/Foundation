<?php

namespace App\Repositories;

use App\Contracts\OperatingExpensePaymentInterface;
use App\Models\OperatingExpensePayment;

class OperatingExpensePaymentRepository extends BaseRepository implements OperatingExpensePaymentInterface
{
    public function __construct()
    {
        parent::__construct('OperatingExpensePayment');
    }

    public function createForExpense(int $expenseId, array $attributes): OperatingExpensePayment
    {
        $payment = $this->model->newQuery()->create([
            'operating_expense_id' => $expenseId,
            ...$attributes,
        ]);

        return $payment->load($this->getEagerLoads());
    }

    public function hasPayment(int $expenseId): bool
    {
        return $this->model->newQuery()
            ->where('operating_expense_id', $expenseId)
            ->exists();
    }
}
