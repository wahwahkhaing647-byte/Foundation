<?php

namespace App\Repositories;

use App\Contracts\DonationPaymentInterface;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\MasterDataCategory;
use App\Models\Media;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

class DonationPaymentRepository extends BaseRepository implements DonationPaymentInterface
{
    public function __construct()
    {
        parent::__construct('DonationPayment');
    }

    public function findForUpdate(int $paymentId): DonationPayment
    {
        return $this->model->newQuery()
            ->with(['status.category', 'donation'])
            ->lockForUpdate()
            ->findOrFail($paymentId);
    }

    public function findForReview(int $paymentId): DonationPayment
    {
        return $this->model->newQuery()
            ->with([
                'status.category',
                'verifier',
                'media',
                'donation.user',
                'donation.project',
                'donation.status',
                'donation.reviews' => static fn (Builder|Relation $query): Builder|Relation => $query
                    ->where('donation_payment_id', $paymentId)
                    ->with('reviewer'),
            ])
            ->findOrFail($paymentId);
    }

    public function searchForVerification(array $filters): LengthAwarePaginator
    {
        $query = $this->model->newQuery()->with([
            'status.category',
            'donation.user',
            'donation.project',
            'donation.status',
        ]);

        $statusKeys = match ($filters['status'] ?? 'pending') {
            'pending' => ['submitted', 'awaiting_collection'],
            'verified' => ['received'],
            'rejected' => ['rejected', 'failed'],
            default => [],
        };

        if ($statusKeys !== []) {
            $query->whereHas('status', static fn (Builder $status): Builder => $status
                ->whereIn('key', $statusKeys)
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'payment-status')));
        }

        if (
            is_string($filters['method'] ?? null)
            && array_key_exists($filters['method'], DonationPayment::METHODS)
        ) {
            $query->where('method', $filters['method']);
        }

        if (is_string($filters['search'] ?? null) && filled($filters['search'])) {
            $search = trim($filters['search']);
            $terms = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];

            $query->where(static function (Builder $query) use ($search, $terms): void {
                $query->where('transaction_reference', 'like', "%{$search}%");

                if (ctype_digit($search)) {
                    $query->orWhereKey((int) $search);
                }

                $query->orWhereHas('donation', static function (Builder $donation) use ($search, $terms): void {
                    $donation->where('donation_code', 'like', "%{$search}%")
                        ->orWhereHas('user', static function (Builder $user) use ($search, $terms): void {
                            $user->where('email', 'like', "%{$search}%")
                                ->orWhere(static function (Builder $name) use ($terms): void {
                                    foreach ($terms as $term) {
                                        $name->where(static fn (Builder $part): Builder => $part
                                            ->where('first_name', 'like', "%{$term}%")
                                            ->orWhere('middle_name', 'like', "%{$term}%")
                                            ->orWhere('last_name', 'like', "%{$term}%"));
                                    }
                                });
                        })
                        ->orWhereHas('project', static fn (Builder $project): Builder => $project
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('project_code', 'like', "%{$search}%"));
                });
            });
        }

        return $query
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(config('pagination.default'))
            ->withQueryString();
    }

    public function verificationSummary(): array
    {
        $count = fn (array $statusKeys): int => (int) $this->model->newQuery()
            ->whereHas('status', static fn (Builder $status): Builder => $status
                ->whereIn('key', $statusKeys)
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'payment-status')))
            ->count();

        return [
            'pending' => $count(['submitted', 'awaiting_collection']),
            'verified' => $count(['received']),
            'rejected' => $count(['rejected', 'failed']),
        ];
    }

    public function statusId(string $key): int
    {
        $category = MasterDataCategory::query()
            ->where('key', 'payment-status')
            ->firstOrFail();

        return $category->items()
            ->where('key', $key)
            ->value('id')
            ?? throw new ModelNotFoundException("Payment status [{$key}] not found.");
    }

    public function addMedia(int $paymentId, array $data): Media
    {
        $payment = $this->model->newQuery()->findOrFail($paymentId);

        return $payment->media()->create($data);
    }

    public function hasVerifiedPaymentForDonation(int $donationId): bool
    {
        return $this->verifiedPaymentsBetween(null, null)
            ->where('donation_id', $donationId)
            ->exists();
    }

    public function verifiedDonationIncome(?int $projectId = null): int|float|string
    {
        return $this->verifiedDonationsQuery($projectId)->sum('amount');
    }

    public function verifiedDonationIncomeByProjectIds(array $projectIds): Collection
    {
        if ($projectIds === []) {
            return collect();
        }

        return $this->verifiedDonationsQuery()
            ->whereIn('project_id', $projectIds)
            ->select('project_id')
            ->selectRaw('SUM(amount) as income')
            ->groupBy('project_id')
            ->get();
    }

    public function verifiedDonationsBetween(
        ?CarbonInterface $fromDate,
        ?CarbonInterface $toDate
    ): Builder {
        $verifiedPayments = fn (): Builder => $this->verifiedPaymentsBetween($fromDate, $toDate);

        return Donation::query()
            ->whereIn(
                'donations.id',
                $verifiedPayments()->select('donation_payments.donation_id')
            )
            ->with(['payments' => static function (Builder|Relation $query) use ($verifiedPayments): void {
                $query->whereIn(
                    'donation_payments.id',
                    $verifiedPayments()->select('donation_payments.id')
                );
                $query->orderBy('verified_at')->orderBy('id');
            }]);
    }

    public function verifiedPaymentsBetween(
        ?CarbonInterface $fromDate,
        ?CarbonInterface $toDate
    ): Builder {
        $query = $this->model->newQuery();
        $this->constrainVerifiedPayments($query, $fromDate, $toDate);

        return $query;
    }

    private function verifiedDonationsQuery(?int $projectId = null): Builder
    {
        return Donation::query()
            ->whereIn(
                'donations.id',
                $this->verifiedPaymentsBetween(null, null)
                    ->select('donation_payments.donation_id')
            )
            ->when($projectId !== null, static fn (Builder $query): Builder => $query
                ->where('project_id', $projectId));
    }

    private function constrainVerifiedPayments(
        Builder|Relation $query,
        ?CarbonInterface $fromDate,
        ?CarbonInterface $toDate
    ): void {
        $query->whereHas('status', static fn (Builder $status): Builder => $status
            ->where('key', 'received')
            ->whereHas('category', static fn (Builder $category): Builder => $category
                ->where('key', 'payment-status')))
            ->whereNotNull('verified_at');

        if ($fromDate !== null) {
            $query->where('verified_at', '>=', $fromDate);
        }

        if ($toDate !== null) {
            $query->where('verified_at', '<=', $toDate);
        }
    }

    public function pendingDonationPayments(?int $projectId = null): int|float|string
    {
        return $this->sumForStatus(['submitted', 'awaiting_collection'], $projectId);
    }

    private function sumForStatus(array $statuses, ?int $projectId): int|float|string
    {
        return $this->model->newQuery()
            ->whereHas('status', static fn (Builder $query) => $query
                ->whereIn('key', $statuses)
                ->whereHas('category', static fn (Builder $category) => $category
                    ->where('key', 'payment-status')))
            ->when($projectId !== null, static fn (Builder $query) => $query
                ->whereHas('donation', static fn (Builder $donation) => $donation
                    ->where('project_id', $projectId)))
            ->sum('amount');
    }
}
