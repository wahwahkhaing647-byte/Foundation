<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Repositories\NotificationRecipientRepository;
use App\Support\AdminDashboardAccess;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use LogicException;
use Throwable;

class NotificationRecipientService
{
    public function __construct(
        private readonly NotificationRecipientRepository $recipients
    ) {}

    public function notifyUsersWithPermission(
        string $permission,
        callable $notificationFactory,
        ?User $excludedActor = null,
        ?callable $authorization = null
    ): void {
        DB::afterCommit(function () use (
            $permission,
            $notificationFactory,
            $excludedActor,
            $authorization
        ): void {
            try {
                $recipients = $this->recipients->usersWithPermission($permission)
                    ->unique(static fn (User $user): int => (int) $user->getKey())
                    ->reject(static fn (User $user): bool => $excludedActor?->is($user) ?? false);
            } catch (Throwable $exception) {
                report($exception);

                return;
            }

            foreach ($recipients as $recipient) {
                try {
                    if ($authorization !== null && ! $authorization($recipient)) {
                        continue;
                    }

                    $notification = $notificationFactory($recipient);

                    if (! $notification instanceof Notification) {
                        throw new LogicException('Notification factories must return a Laravel notification.');
                    }

                    $this->deliver($recipient, $notification);
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        });
    }

    public function notifyAfterCommit(User $recipient, Notification $notification): void
    {
        DB::afterCommit(function () use ($recipient, $notification): void {
            $this->deliver($recipient, $notification);
        });
    }

    public function workspaceRoute(
        User $recipient,
        string $permission,
        string $routeName,
        array $routeParameters = []
    ): string {
        $roles = $recipient->relationLoaded('roles')
            ? $recipient->getRelation('roles')
            : $recipient->roles()->with('permissions')->where('guard_name', 'web')->get();

        $role = $roles->first(static fn (Role $candidate): bool => $candidate->guard_name === 'web'
            && $candidate->permissions->contains(
                static fn ($candidatePermission): bool => $candidatePermission->guard_name === 'web'
                    && $candidatePermission->name === $permission
            ));

        $role ??= $roles->first(static fn (Role $candidate): bool => $candidate->guard_name === 'web');

        if (! $role instanceof Role) {
            throw new LogicException('Notification recipients must have an assigned web workspace role.');
        }

        return route($routeName, [
            'roleSlug' => AdminDashboardAccess::slugFor($role),
            ...$routeParameters,
        ]);
    }

    private function deliver(User $recipient, Notification $notification): void
    {
        try {
            $recipient->notify($notification);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
