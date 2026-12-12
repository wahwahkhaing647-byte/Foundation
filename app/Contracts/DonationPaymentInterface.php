<?php

namespace App\Contracts;

use App\Models\DonationPayment;
use App\Models\Media;

interface DonationPaymentInterface extends BaseInterface
{
    public function statusId(string $key): int;

    public function findForDonationForUpdate(int $donationId): ?DonationPayment;

    public function addMedia(int $paymentId, array $data): Media;
}
