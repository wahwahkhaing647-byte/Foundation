<?php

namespace Tests\Feature;

use App\Events\UserRegistered;
use App\Mail\VerificationCodeMail;
use App\Models\User;
use App\Notifications\AdminResponseNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationSentListenerTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_sent_is_logged_without_resending_or_persisting_another_notification(): void
    {
        $recipient = User::factory()->create();
        $notification = new AdminResponseNotification('Private title', 'Private message.');
        $notification->id = 'notification-test-id';

        Log::shouldReceive('info')
            ->once()
            ->with('Notification delivered.', [
                'notification_id' => 'notification-test-id',
                'notification_class' => AdminResponseNotification::class,
                'channel' => 'database',
                'notifiable_type' => User::class,
                'notifiable_id' => $recipient->getKey(),
            ]);

        Event::dispatch(new NotificationSent($recipient, $notification, 'database'));

        $this->assertSame(0, $recipient->notifications()->count());
    }

    public function test_existing_otp_event_listener_remains_registered(): void
    {
        Mail::fake();
        Event::dispatch(new UserRegistered('otp@example.com', '123456'));

        $this->assertCount(1, Mail::sent(VerificationCodeMail::class));
    }

    public function test_registered_event_sends_one_email_verification_notification(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        Notification::fake();

        Event::dispatch(new Registered($user));

        $this->assertCount(1, Notification::sent($user, VerifyEmail::class));
    }
}
