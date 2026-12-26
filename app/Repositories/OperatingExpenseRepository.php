<?php

namespace App\Repositories;

use App\Contracts\OperatingExpenseInterface;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\OperatingExpense;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OperatingExpenseRepository extends BaseRepository implements OperatingExpenseInterface
{
    public function __construct()
    {
        parent::__construct('OperatingExpense');
    }

    public function search(array $filters): LengthAwarePaginator
    {
        $query = $this->model->newQuery()->with($this->getEagerLoads());

        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $query->where(static function (Builder $query) use ($search): void {
                $query->where('expense_code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('payee_name', 'like', "%{$search}%")
                    ->orWhere('payee_reference', 'like', "%{$search}%");
            });
        }

        if (filled($filters['category_id'] ?? null)) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (filled($filters['status'] ?? null)) {
            $query->whereHas('status', static fn (Builder $status): Builder => $status
                ->where('key', $filters['status'])
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'operating-expense-status')));
        }

        $perPage = (int) request()->integer('per_page');
        $options = config('pagination.options', [10, 20, 50, 100]);
        $perPage = in_array($perPage, $options, true)
            ? $perPage
            : (int) config('pagination.default', 10);

        return $query->latest('expense_date')->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForUpdate(int $id): OperatingExpense
    {
        return $this->model->newQuery()->with('status')
            ->lockForUpdate()
            ->findOrFail($id);
    }

    public function findForReview(int $id): OperatingExpense
    {
        return $this->model->newQuery()
            ->with($this->getEagerLoads())
            ->findOrFail($id);
    }

    public function removeSupportingDocuments(OperatingExpense $expense, array $documentIds): array
    {
        $documentIds = array_values(array_unique(array_map('intval', $documentIds)));
        if ($documentIds === []) {
            return [];
        }

        $documents = $expense->media()->whereKey($documentIds)->get();
        if ($documents->count() !== count($documentIds)) {
            throw ValidationException::withMessages([
                'remove_supporting_documents' => 'One or more selected supporting documents are invalid.',
            ]);
        }

        $deletedCount = $expense->media()->whereKey($documentIds)->delete();
        if ($deletedCount !== count($documentIds)) {
            throw new RuntimeException('The selected supporting documents could not be removed.');
        }

        return $documents->pluck('url')->filter()->values()->all();
    }

    public function statusId(string $key): int
    {
        return $this->masterItemId('operating-expense-status', $key);
    }

    public function categoryId(string $key): int
    {
        return $this->masterItemId('operating-expense-category', $key);
    }

    public function categoryOptions(): Collection
    {
        return MasterDataItem::query()
            ->where('is_active', true)
            ->whereHas('category', static fn (Builder $category): Builder => $category
                ->where('key', 'operating-expense-category')
                ->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get(['id', 'master_data_category_id', 'key', 'value', 'label']);
    }

    public function summary(): array
    {
        $paidCents = $this->paidTotalCents();
        $counts = $this->model->newQuery()
            ->join('master_data_items as expense_status', 'expense_status.id', '=', 'operating_expenses.status_id')
            ->join('master_data_categories as expense_status_category', 'expense_status_category.id', '=', 'expense_status.master_data_category_id')
            ->where('expense_status_category.key', 'operating-expense-status')
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN expense_status.key = ? THEN 1 ELSE 0 END) as draft_count', ['draft'])
            ->selectRaw('SUM(CASE WHEN expense_status.key = ? THEN 1 ELSE 0 END) as pending_count', ['pending'])
            ->selectRaw('SUM(CASE WHEN expense_status.key = ? THEN 1 ELSE 0 END) as approved_count', ['approved'])
            ->selectRaw('SUM(CASE WHEN expense_status.key = ? THEN 1 ELSE 0 END) as paid_count', ['paid'])
            ->selectRaw('SUM(CASE WHEN expense_status.key = ? THEN 1 ELSE 0 END) as rejected_count', ['rejected'])
            ->selectRaw('SUM(CASE WHEN expense_status.key = ? THEN 1 ELSE 0 END) as cancelled_count', ['cancelled'])
            ->first();

        return [
            'total_count' => (int) ($counts->total_count ?? 0),
            'draft_count' => (int) ($counts->draft_count ?? 0),
            'pending_count' => (int) ($counts->pending_count ?? 0),
            'approved_count' => (int) ($counts->approved_count ?? 0),
            'paid_count' => (int) ($counts->paid_count ?? 0),
            'rejected_count' => (int) ($counts->rejected_count ?? 0),
            'cancelled_count' => (int) ($counts->cancelled_count ?? 0),
            'paid_total_cents' => $paidCents,
            'paid_total' => number_format($paidCents / 100, 2, '.', ''),
        ];
    }

    public function paidTotalCents(?CarbonInterface $fromDate = null, ?CarbonInterface $toDate = null): int
    {
        $query = $this->model->newQuery()
            ->join('operating_expense_payments as payment', 'payment.operating_expense_id', '=', 'operating_expenses.id')
            ->join('master_data_items as expense_status', 'expense_status.id', '=', 'operating_expenses.status_id')
            ->join('master_data_categories as expense_status_category', 'expense_status_category.id', '=', 'expense_status.master_data_category_id')
            ->where('expense_status_category.key', 'operating-expense-status')
            ->where('expense_status.key', 'paid');

        if ($fromDate !== null) {
            $query->where('payment.payment_date', '>=', $fromDate->toDateString());
        }
        if ($toDate !== null) {
            $query->where('payment.payment_date', '<=', $toDate->toDateString());
        }

        $amount = $query->sum('payment.amount');

        return (int) round((float) $amount * 100);
    }

    public function approvedUnpaidTotalCents(): int
    {
        $amount = $this->model->newQuery()
            ->join('master_data_items as expense_status', 'expense_status.id', '=', 'operating_expenses.status_id')
            ->join('master_data_categories as expense_status_category', 'expense_status_category.id', '=', 'expense_status.master_data_category_id')
            ->where('expense_status_category.key', 'operating-expense-status')
            ->where('expense_status.key', 'approved')
            ->whereNotExists(static fn ($payments) => $payments
                ->selectRaw('1')
                ->from('operating_expense_payments as payment')
                ->whereColumn('payment.operating_expense_id', 'operating_expenses.id'))
            ->sum('operating_expenses.amount');

        return (int) round((float) $amount * 100);
    }

    public function lockFundWorkflow(): void
    {
        MasterDataCategory::query()
            ->where('key', 'operating-expense-status')
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function masterItemId(string $categoryKey, string $itemKey): int
    {
        $category = MasterDataCategory::query()->where('key', $categoryKey)->firstOrFail();
        $id = MasterDataItem::query()
            ->where('master_data_category_id', $category->getKey())
            ->where('key', $itemKey)
            ->value('id');

        if ($id === null) {
            throw new ModelNotFoundException("Operating expense {$categoryKey} item [{$itemKey}] not found.");
        }

        return (int) $id;
    }
}
