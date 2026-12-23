<?php

namespace App\Providers;

use App\Support\Listeners\LogNotificationSent;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Notifications\Events\NotificationSent;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        NotificationSent::class => [
            LogNotificationSent::class.'@handle',
        ],
    ];

    protected function configureEmailVerification()
    {
        // Laravel's core event provider registers this listener.
    }
}
