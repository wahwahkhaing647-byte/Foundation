<?php

namespace App\Contracts;

use App\Models\ContactMessage;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ContactMessageInterface extends BaseInterface
{
    public function statusId(string $key): int;

    public function submit(array $data): ContactMessage;

    public function paginateForAdmin(array $filters): LengthAwarePaginator;

    public function awaitingReviewCount(): int;

    public function findForAdmin(int $contactMessageId): ContactMessage;

    public function statusOptions(): Collection;

    public function findForStatusUpdate(int $contactMessageId): ContactMessage;

    public function activeStatus(int $statusId): MasterDataItem;

    public function updateStatus(ContactMessage $contactMessage, array $attributes): ContactMessage;
}
