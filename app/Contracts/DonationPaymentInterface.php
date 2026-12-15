<?php

namespace App\Contracts;

use App\Models\DonationPayment;
use App\Models\Media;
use Illuminate\Support\Collection;

interface DonationPaymentInterface extends BaseInterface
{
    public function statusId(string $key): int;

    public function findForUpdate(int $paymentId): DonationPayment;

    public function addMedia(int $paymentId, array $data): Media;

    public function hasVerifiedPaymentForDonation(int $donationId): bool;

    public function verifiedDonationIncome(?int $projectId = null): int|float|string;

    /**
     * @return Collection<int, object{project_id: int, income: int|float|string}>
     */
    public function verifiedDonationIncomeByProjectIds(array $projectIds): Collection;

    public function pendingDonationPayments(?int $projectId = null): int|float|string;
}
