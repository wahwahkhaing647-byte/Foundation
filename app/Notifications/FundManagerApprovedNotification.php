<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FundManagerApprovedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly ?string $reviewNote = null) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Fund Manager Application Approved!',
            'message' => 'Congratulations! Your Fund Manager role has been approved by the Super Admin. Please log out and log in again to access your Fund Manager Dashboard.'
                .(filled($this->reviewNote) ? ' Administrator response: '.$this->reviewNote : ''),
            'action_url' => route('logout'),
            'action_method' => 'POST',
        ];
    }
}
