<?php

namespace App\Support\Listeners;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Log;

class LogNotificationSent
{
    public function handle(NotificationSent $event): void
    {
        $notifiable = $event->notifiable;

        Log::info('Notification delivered.', [
            'notification_id' => $event->notification->id ?? null,
            'notification_class' => $event->notification::class,
            'channel' => $event->channel,
            'notifiable_type' => is_object($notifiable) ? $notifiable::class : get_debug_type($notifiable),
            'notifiable_id' => $notifiable instanceof Model ? $notifiable->getKey() : null,
        ]);
    }
}
