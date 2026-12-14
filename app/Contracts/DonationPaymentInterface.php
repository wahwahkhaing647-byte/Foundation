<?php

namespace App\Contracts;

use App\Models\DonationPayment;
use App\Models\Media;

interface DonationPaymentInterface extends BaseInterface
{
    public function statusId(string $key): int;

    public function findForUpdate(int $paymentId): DonationPayment;

    public function addMedia(int $paymentId, array $data): Media;

    public function hasVerifiedPaymentForDonation(int $donationId): bool;

    public function verifiedDonationIncome(?int $projectId = null): int|float|string;

    public function pendingDonationPayments(?int $projectId = null): int|float|string;
}
