<?php

namespace App\Repositories;

use App\Contracts\DonationPaymentInterface;
use App\Models\DonationPayment;
use App\Models\MasterDataCategory;
use App\Models\Media;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class DonationPaymentRepository extends BaseRepository implements DonationPaymentInterface
{
    public function __construct()
    {
        parent::__construct('DonationPayment');
    }

    public function findForDonationForUpdate(int $donationId): ?DonationPayment
    {
        return $this->model->newQuery()
            ->where('donation_id', $donationId)
            ->lockForUpdate()
            ->first();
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
}
