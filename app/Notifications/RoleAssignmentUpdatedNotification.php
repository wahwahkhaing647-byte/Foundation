<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class RoleAssignmentUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $message,
        private readonly ?int $roleAssignmentChangeId = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->roleAssignmentChangeId !== null
                ? 'Confirm role change'
                : 'Role assignments updated',
            'message' => $this->message,
            'action_url' => $this->roleAssignmentChangeId !== null
                ? route('role-assignment-changes.confirm', [
                    'roleAssignmentChange' => $this->roleAssignmentChangeId,
                ])
                : URL::signedRoute('role-assignment.refresh', [
                    'user' => $notifiable->getKey(),
                ]),
            'action_method' => $this->roleAssignmentChangeId !== null ? 'POST' : 'GET',
            'event' => 'role_assignment.updated',
            'record_id' => $this->roleAssignmentChangeId,
            'role_assignment_change_id' => $this->roleAssignmentChangeId,
            'role_assignment_status' => $this->roleAssignmentChangeId !== null ? 'pending' : null,
        ];
    }
}
