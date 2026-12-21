<?php

namespace App\Repositories;

use App\Contracts\ContactMessageInterface;
use App\Models\ContactMessage;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ContactMessageRepository extends BaseRepository implements ContactMessageInterface
{
    public function __construct()
    {
        parent::__construct('ContactMessage');
    }

    public function statusId(string $key): int
    {
        $statusId = MasterDataItem::query()
            ->where('key', $key)
            ->where('is_active', true)
            ->whereHas('category', static fn ($query) => $query
                ->where('key', 'contact-message-status')
                ->where('is_active', true))
            ->value('id');

        if ($statusId === null) {
            throw new ModelNotFoundException(
                "Contact message status [{$key}] was not found."
            );
        }

        return (int) $statusId;
    }

    public function submit(array $data): ContactMessage
    {
        $contactMessage = new ContactMessage();
        $contactMessage->forceFill($data);
        $contactMessage->saveOrFail();

        return $contactMessage;
    }

    public function paginateForAdmin(array $filters): LengthAwarePaginator
    {
        $query = $this->model->newQuery()
            ->with(['user', 'status', 'reviewer'])
            ->when(filled($filters['status_id'] ?? null), static function (Builder $query) use ($filters): void {
                $query->where('status_id', (int) $filters['status_id']);
            })
            ->when(filled($filters['from'] ?? null), static function (Builder $query) use ($filters): void {
                $query->whereDate('created_at', '>=', $filters['from']);
            })
            ->when(filled($filters['to'] ?? null), static function (Builder $query) use ($filters): void {
                $query->whereDate('created_at', '<=', $filters['to']);
            });

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $term = "%{$search}%";
            $query->where(static function (Builder $query) use ($term): void {
                $query
                    ->where('visitor_name', 'like', $term)
                    ->orWhere('visitor_email', 'like', $term)
                    ->orWhereHas('user', static function (Builder $user) use ($term): void {
                        $user
                            ->where('email', 'like', $term)
                            ->orWhere('first_name', 'like', $term)
                            ->orWhere('middle_name', 'like', $term)
                            ->orWhere('last_name', 'like', $term);
                    });
            });
        }

        $perPage = (int) ($filters['per_page'] ?? config('pagination.default', 10));
        $options = config('pagination.options', [10, 20, 50, 100]);
        if (! in_array($perPage, $options, true)) {
            $perPage = (int) config('pagination.default', 10);
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function awaitingReviewCount(): int
    {
        return $this->model->newQuery()
            ->whereHas('status', static fn (Builder $status): Builder => $status
                ->whereIn('key', ['new', 'in-progress'])
                ->whereHas('category', static fn (Builder $category): Builder => $category
                    ->where('key', 'contact-message-status')))
            ->count();
    }

    public function findForAdmin(int $contactMessageId): ContactMessage
    {
        return $this->model->newQuery()
            ->with(['user', 'status', 'reviewer'])
            ->findOrFail($contactMessageId);
    }

    public function statusOptions(): Collection
    {
        return MasterDataItem::query()
            ->where('is_active', true)
            ->whereHas('category', static fn ($query) => $query
                ->where('key', 'contact-message-status')
                ->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get(['id', 'key', 'value', 'label']);
    }

    public function findForStatusUpdate(int $contactMessageId): ContactMessage
    {
        return $this->model->newQuery()
            ->with('status')
            ->lockForUpdate()
            ->findOrFail($contactMessageId);
    }

    public function activeStatus(int $statusId): MasterDataItem
    {
        return MasterDataItem::query()
            ->whereKey($statusId)
            ->where('is_active', true)
            ->whereHas('category', static fn ($query) => $query
                ->where('key', 'contact-message-status')
                ->where('is_active', true))
            ->firstOrFail();
    }

    public function updateStatus(
        ContactMessage $contactMessage,
        array $attributes
    ): ContactMessage {
        $contactMessage->forceFill($attributes);
        $contactMessage->saveOrFail();

        return $contactMessage;
    }
}
