<?php
namespace App\Repositories;

use App\Contracts\DonationInterface;
use App\Models\Donation;
use App\Models\MasterDataCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class DonationRepository extends BaseRepository implements DonationInterface
{
    public function __construct()
    {
        parent::__construct('Donation');
    }

    public function search(array $filters): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)
            ->latest('donated_at')
            ->paginate(config('pagination.default'))
            ->withQueryString();
    }

    public function exportQuery(array $filters): Builder
    {
        return $this->filteredQuery($filters)->latest('donated_at');
    }

    public function indexSummary(): array
    {
        $summary = $this->model->newQuery()
            ->leftJoin('master_data_items as donation_status', 'donations.status_id', '=', 'donation_status.id')
            ->leftJoin('master_data_categories as status_category', 'donation_status.master_data_category_id', '=', 'status_category.id')
            ->selectRaw('COUNT(donations.id) as total_donations')
            ->selectRaw("SUM(CASE WHEN status_category.key = 'payment-status' AND donation_status.key = 'received' THEN 1 ELSE 0 END) as received_donations")
            ->selectRaw("SUM(CASE WHEN status_category.key = 'payment-status' AND donation_status.key IN ('pending', 'rejected', 'failed') THEN 1 ELSE 0 END) as pending_donations")
            ->selectRaw("SUM(CASE WHEN status_category.key = 'payment-status' AND donation_status.key IN ('rejected', 'failed') THEN 1 ELSE 0 END) as failed_donations")
            ->selectRaw('COALESCE(AVG(donations.amount), 0) as average_donation')
            ->first();

        return [
            'total_donations' => (int) $summary->total_donations,
            'received_donations' => (int) $summary->received_donations,
            'pending_donations' => (int) $summary->pending_donations,
            'failed_donations' => (int) $summary->failed_donations,
            'average_donation' => (float) $summary->average_donation,
            'legacy_received_without_payment' => $this->model->newQuery()
                ->whereHas('status', fn (Builder $status): Builder => $this->receivedDonationStatus($status))
                ->whereDoesntHave('payments', fn (Builder $payment): Builder => $this->receivedPaymentConstraint($payment))
                ->count(),
        ];
    }

    private function filteredQuery(array $filters): Builder
    {
        $query = $this->model->newQuery()->with([
            'user',
            'project',
            'status',
            'latestPayment.status',
        ])->withCount('payments');

        if (is_string($filters['search'] ?? null) && filled($filters['search'])) {
            $search = trim($filters['search']);
            $terms = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $query->where(function (Builder $query) use ($search, $terms): void {
                $query->where('donation_code', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $user) use ($search, $terms): void {
                        $user->where(function (Builder $identity) use ($search, $terms): void {
                            $identity->where('email', 'like', "%{$search}%")
                                ->orWhere(function (Builder $name) use ($terms): void {
                                    foreach ($terms as $term) {
                                        $name->where(static fn (Builder $part): Builder => $part
                                            ->where('first_name', 'like', "%{$term}%")
                                            ->orWhere('middle_name', 'like', "%{$term}%")
                                            ->orWhere('last_name', 'like', "%{$term}%"));
                                    }
                                });
                        });
                    })
                    ->orWhereHas('latestPayment', static fn (Builder $payment): Builder => $payment
                        ->where('transaction_reference', 'like', "%{$search}%"))
                    ->orWhereHas('project', static fn (Builder $project): Builder => $project
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('project_code', 'like', "%{$search}%"));
            });
        }

        if (
            is_string($filters['method'] ?? null)
            && array_key_exists($filters['method'], \App\Models\DonationPayment::METHODS)
        ) {
            $query->whereHas('latestPayment', static fn (Builder $payment): Builder => $payment
                ->where('method', $filters['method']));
        }

        if (is_string($filters['status'] ?? null) && filled($filters['status'])) {
            $status = $filters['status'];
            $statusKeys = match ($status) {
                'received' => ['received'],
                'pending' => ['pending', 'rejected', 'failed'],
                'failed' => ['rejected', 'failed'],
                default => [],
            };

            if ($statusKeys !== []) {
                $query->whereHas('status', static fn (Builder $donationStatus): Builder => $donationStatus
                    ->whereIn('key', $statusKeys)
                    ->whereHas('category', static fn (Builder $category): Builder => $category
                        ->where('key', 'payment-status')));
            }
        }

        if (($filters['legacy_missing_payment'] ?? null) === '1') {
            $query->whereHas('status', fn (Builder $status): Builder => $this->receivedDonationStatus($status))
                ->whereDoesntHave('payments', fn (Builder $payment): Builder => $this->receivedPaymentConstraint($payment));
        }

        return $query;
    }

    private function receivedDonationStatus(Builder $status): Builder
    {
        return $status->where('key', 'received')
            ->whereHas('category', static fn (Builder $category): Builder => $category
                ->where('key', 'payment-status'));
    }

    private function receivedPaymentConstraint(Builder $payment): Builder
    {
        return $payment->whereHas('status', fn (Builder $status): Builder => $this->receivedDonationStatus($status));
    }

    public function forUser(int $userId): LengthAwarePaginator
    {
        return $this->model->newQuery()->with([
            'project',
            'status',
            'reviewer',
            'reviews.reviewer',
            'reviews.payment',
            'payments.status',
            'payments.media',
            'payments.verifier',
            'certificate',
        ])
            ->where('user_id', $userId)->latest()->paginate(config('pagination.default'))->withQueryString();
    }

    public function findForUpdate(int $id): Donation
    {
        return $this->model->newQuery()->with('status')
            ->lockForUpdate()->findOrFail($id);
    }

    public function findForReview(int $id): Donation
    {
        return $this->model->newQuery()->with([
            'user',
            'project.media',
            'status',
            'reviewer',
            'reviews.reviewer',
            'reviews.payment',
            'payments.status',
            'payments.media',
            'payments.verifier',
        ])->findOrFail($id);
    }

    public function statusId(string $key): int
    {
        $category = MasterDataCategory::query()
            ->where('key', 'payment-status')
            ->firstOrFail();

        return $category->items()
            ->where('key', $key)
            ->value('id')
            ?? throw new ModelNotFoundException("Donation status [{$key}] not found.");
    }

}
