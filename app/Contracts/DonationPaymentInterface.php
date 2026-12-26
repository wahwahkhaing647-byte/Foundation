<?php

namespace App\Contracts;

use App\Models\DonationPayment;
use App\Models\Media;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface DonationPaymentInterface extends BaseInterface
{
    public function statusId(string $key): int;

    public function findForUpdate(int $paymentId): DonationPayment;

    public function findForReview(int $paymentId): DonationPayment;

    public function searchForVerification(array $filters): LengthAwarePaginator;

    public function verificationSummary(): array;

    public function addMedia(int $paymentId, array $data): Media;

    public function hasVerifiedPaymentForDonation(int $donationId): bool;

    public function recordAllocationSnapshot(
        int $paymentId,
        int $percentage,
        string $generalSupportAmount,
        string $projectFundAmount
    ): DonationPayment;

    public function verifiedPaymentsBetween(
        ?CarbonInterface $fromDate,
        ?CarbonInterface $toDate
    ): Builder;

    public function verifiedDonationsBetween(
        ?CarbonInterface $fromDate,
        ?CarbonInterface $toDate
    ): Builder;

    public function verifiedDonationIncome(?int $projectId = null): int|float|string;

    public function verifiedGrossDonationIncome(): int|float|string;

    public function generalSupportDonationIncome(?CarbonInterface $fromDate = null, ?CarbonInterface $toDate = null): int|float|string;

    public function generalSupportPaymentsBetween(
        ?CarbonInterface $fromDate,
        ?CarbonInterface $toDate
    ): LengthAwarePaginator;

    /**
     * @return Collection<int, object{project_id: int, income: int|float|string}>
     */
    public function verifiedDonationIncomeByProjectIds(array $projectIds): Collection;

    public function pendingDonationPayments(?int $projectId = null): int|float|string;
}
