<?php

namespace App\Repositories;

use App\Contracts\DonationPaymentInterface;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\MasterDataCategory;
use App\Models\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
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
        return $this->model->newQuery()
            ->where('donation_id', $donationId)
            ->whereHas('status', static fn (Builder $query) => $query
                ->where('key', 'received')
                ->whereHas('category', static fn (Builder $category) => $category
                    ->where('key', 'payment-status')))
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

    private function verifiedDonationsQuery(?int $projectId = null): Builder
    {
        return Donation::query()
            ->whereHas('payments', static fn (Builder $payment): Builder => $payment
                ->whereHas('status', static fn (Builder $status): Builder => $status
                    ->where('key', 'received')
                    ->whereHas('category', static fn (Builder $category): Builder => $category
                        ->where('key', 'payment-status'))))
            ->when($projectId !== null, static fn (Builder $query): Builder => $query
                ->where('project_id', $projectId));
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
