<?php

namespace App\Services;

use App\Contracts\ContactMessageInterface;
use App\Models\ContactMessage;
use App\Models\MasterDataItem;
use App\Models\User;
use App\Notifications\AdminResponseNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ContactMessages extends Common
{
    protected ContactMessageInterface $contactMessageRepository;

    public function __construct(
        ContactMessageInterface $repository,
        private readonly ActivityLogService $activityLogs,
        private readonly NotificationRecipientService $notificationRecipients
    )
    {
        parent::__construct($repository);
        $this->contactMessageRepository = $repository;
    }

    public function submit(?User $user, array $data): ContactMessage
    {
        return DB::transaction(function () use ($user, $data): ContactMessage {
            try {
                $statusId = $this->contactMessageRepository->statusId('new');
            } catch (ModelNotFoundException) {
                throw ValidationException::withMessages([
                    'contact' => 'Contact submissions are temporarily unavailable.',
                ]);
            }

            $attributes = [
                'status_id' => $statusId,
                'message' => trim($data['message']),
                'reviewed_by' => null,
                'reviewed_at' => null,
            ];

            if ($user instanceof User) {
                $attributes['user_id'] = $user->getKey();
                $attributes['visitor_name'] = $user->name;
                $attributes['visitor_email'] = $user->email;
            } else {
                $attributes['user_id'] = null;
                $attributes['visitor_name'] = trim($data['visitor_name']);
                $attributes['visitor_email'] = trim(strtolower($data['visitor_email']));
            }

            $contactMessage = $this->contactMessageRepository->submit($attributes);
            $this->notificationRecipients->notifyUsersWithPermission(
                'view contact messages',
                fn (User $recipient): AdminResponseNotification => new AdminResponseNotification(
                    'New contact message submitted',
                    'A contact message is awaiting review.',
                    $this->notificationRecipients->workspaceRoute(
                        $recipient,
                        'view contact messages',
                        'role.contact-messages.show',
                        ['contactMessage' => $contactMessage->getKey()]
                    ),
                    'contact_message.submitted'
                ),
                $user,
                fn (User $recipient): bool => Gate::forUser($recipient)
                    ->allows('view', $contactMessage)
            );

            return $contactMessage;
        });
    }

    public function getAdminIndexData(array $filters): array
    {
        return [
            'messages' => $this->contactMessageRepository->paginateForAdmin($filters),
            'statuses' => $this->contactMessageRepository->statusOptions(),
            'filters' => $filters,
        ];
    }

    public function awaitingReviewCount(): int
    {
        Gate::authorize('view contact messages');

        return $this->contactMessageRepository->awaitingReviewCount();
    }

    public function findForAdmin(int $contactMessageId): ContactMessage
    {
        return $this->contactMessageRepository->findForAdmin($contactMessageId);
    }

    /**
     * @return Collection<int, MasterDataItem>
     */
    public function validNextStatuses(ContactMessage $contactMessage): Collection
    {
        $currentKey = $contactMessage->status?->key;
        $allowedKeys = match ($currentKey) {
            'new' => ['in-progress', 'reviewed'],
            'in-progress' => ['reviewed'],
            'reviewed' => ['closed'],
            default => [],
        };

        if ($allowedKeys === []) {
            return new Collection();
        }

        return $this->contactMessageRepository->statusOptions()
            ->whereIn('key', $allowedKeys)
            ->sortBy(static fn ($status): int => (int) ($status->sort_order ?? 0));
    }

    public function updateStatus(
        int $contactMessageId,
        int $targetStatusId,
        User $reviewer
    ): ContactMessage {
        return DB::transaction(function () use (
            $contactMessageId,
            $targetStatusId,
            $reviewer
        ): ContactMessage {
            $contactMessage = $this->contactMessageRepository
                ->findForStatusUpdate($contactMessageId);

            try {
                $targetStatus = $this->contactMessageRepository
                    ->activeStatus($targetStatusId);
            } catch (ModelNotFoundException) {
                throw ValidationException::withMessages([
                    'status_id' => 'The selected status is invalid or inactive.',
                ]);
            }

            $currentKey = $contactMessage->status?->key;
            $targetKey = $targetStatus->key;
            $validTargets = match ($currentKey) {
                'new' => ['in-progress', 'reviewed'],
                'in-progress' => ['reviewed'],
                'reviewed' => ['closed'],
                default => [],
            };

            if (! in_array($targetKey, $validTargets, true)) {
                throw ValidationException::withMessages([
                    'status_id' => 'This status transition is not allowed.',
                ]);
            }

            $attributes = ['status_id' => $targetStatus->getKey()];

            if (
                $targetKey === 'reviewed'
                && $contactMessage->reviewed_at === null
            ) {
                $attributes['reviewed_by'] = $reviewer->getKey();
                $attributes['reviewed_at'] = now();
            }

            $updated = $this->contactMessageRepository
                ->updateStatus($contactMessage, $attributes);

            $this->activityLogs->record(
                'Status Updated',
                'Contact Message',
                'Contact message status updated.',
                $updated,
                [
                    'previous_status' => $currentKey,
                    'new_status' => $targetKey,
                ]
            );

            $updated->loadMissing('user');
            if ($updated->user instanceof User) {
                $statusLabel = $targetStatus->label ?? $targetStatus->value;
                $this->notificationRecipients->notifyAfterCommit(
                    $updated->user,
                    new AdminResponseNotification(
                        'Contact message status updated',
                        "Your contact message status is now {$statusLabel}.",
                        event: 'contact_message.status_updated'
                    )
                );
            }

            return $updated;
        });
    }
}
