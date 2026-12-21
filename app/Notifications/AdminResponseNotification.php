<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AdminResponseNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $title,
        private readonly string $message,
        private readonly ?string $actionUrl = null,
        private readonly string $event = 'account.update',
        private readonly int|string|null $recordId = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return array_filter([
            'title' => $this->title,
            'message' => $this->message,
            'action_url' => $this->actionUrl,
            'event' => $this->event,
            'record_id' => $this->recordId,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
