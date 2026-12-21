<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class FundManagerApprovedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly bool $directAssignment = false,
        private readonly ?int $roleAssignmentChangeId = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->directAssignment
                ? 'Fund Manager Role Assigned'
                : 'Fund Manager Application Approved!',
            'message' => ($this->directAssignment
                ? 'A Super Admin assigned you the Fund Manager role. Log out and log in again to access your Fund Manager workspace.'
                : 'Congratulations! Your Fund Manager role has been approved by the Super Admin. Please log out and log in again to access your Fund Manager Dashboard.'),
            'action_url' => $this->roleAssignmentChangeId !== null
                ? route('role-assignment-changes.confirm', [
                    'roleAssignmentChange' => $this->roleAssignmentChangeId,
                ])
                : URL::signedRoute('role-assignment.refresh', [
                    'user' => $notifiable->getKey(),
                ]),
            'action_method' => $this->roleAssignmentChangeId !== null ? 'POST' : 'GET',
            'event' => $this->directAssignment ? 'role_assignment.assigned' : 'role_application.approved',
            'record_id' => $this->roleAssignmentChangeId,
            'role_assignment_change_id' => $this->roleAssignmentChangeId,
            'role_assignment_status' => $this->roleAssignmentChangeId !== null ? 'pending' : null,
        ];
    }
}
