<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AdminResponseNotification;
use App\Services\NotificationRecipientService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class NotificationRecipientServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_permission_recipients_are_authorized_deduplicated_and_actor_is_excluded(): void
    {
        $permission = Permission::query()->create([
            'name' => 'verify payments',
            'guard_name' => 'web',
        ]);
        $viewPayments = Permission::query()->create([
            'name' => 'view payments',
            'guard_name' => 'web',
        ]);
        $firstRole = Role::query()->create([
            'name' => 'payment-reviewer',
            'guard_name' => 'web',
        ]);
        $secondRole = Role::query()->create([
            'name' => 'payment-auditor',
            'guard_name' => 'web',
        ]);
        $firstRole->givePermissionTo($permission);
        $firstRole->givePermissionTo($viewPayments);
        $secondRole->givePermissionTo($permission);
        $secondRole->givePermissionTo($viewPayments);

        $recipient = User::factory()->create();
        $recipient->assignRole([$firstRole, $secondRole]);
        $superAdminRole = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $superAdminRole->givePermissionTo($permission);
        $superAdminRole->givePermissionTo($viewPayments);
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole($superAdminRole);

        $actor = User::factory()->create();
        $actor->assignRole($firstRole);
        $paymentOnlyRole = Role::query()->create([
            'name' => 'payment-verification-only',
            'guard_name' => 'web',
        ]);
        $paymentOnlyRole->givePermissionTo($permission);
        $paymentOnlyUser = User::factory()->create();
        $paymentOnlyUser->assignRole($paymentOnlyRole);
        $unauthorized = User::factory()->create();
        $assistanceAdminRole = Role::query()->firstOrCreate([
            'name' => 'assistance-admin',
            'guard_name' => 'web',
        ]);
        $assistanceAdminRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'review assistance applications',
            'guard_name' => 'web',
        ]));
        $unauthorized->assignRole($assistanceAdminRole);

        app(NotificationRecipientService::class)->notifyUsersWithPermission(
            'verify payments',
            static fn (User $user): AdminResponseNotification => new AdminResponseNotification(
                'Donation payment submitted',
                'A donation payment is awaiting verification.',
                event: 'donation_payment.submitted',
                recordId: 123
            ),
            $actor,
            static fn (User $user): bool => $user->can('view payments')
        );

        $this->assertSame(1, $recipient->notifications()->count());
        $this->assertSame(1, $superAdmin->notifications()->count());
        $this->assertSame(0, $actor->notifications()->count());
        $this->assertSame(0, $paymentOnlyUser->notifications()->count());
        $this->assertSame(0, $unauthorized->notifications()->count());

        $payload = $recipient->notifications()->firstOrFail()->data;
        $this->assertSame('donation_payment.submitted', $payload['event']);
        $this->assertSame(123, $payload['record_id']);
        $this->assertStringNotContainsString('proof', json_encode($payload));
        $this->assertStringNotContainsString('account', json_encode($payload));
    }

    public function test_workflow_succeeds_when_no_user_has_the_required_permission(): void
    {
        Permission::query()->firstOrCreate([
            'name' => 'view contact messages',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->create([
            'name' => 'ordinary-user',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        app(NotificationRecipientService::class)->notifyUsersWithPermission(
            'view contact messages',
            static fn (User $recipient): AdminResponseNotification => new AdminResponseNotification(
                'New contact message submitted',
                'A contact message is awaiting review.',
                event: 'contact_message.submitted'
            )
        );

        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_notification_failure_does_not_abort_committed_work_or_other_recipients(): void
    {
        $permission = Permission::query()->create([
            'name' => 'review workflow items',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->create([
            'name' => 'workflow-reviewer',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $failingRecipient = User::factory()->create();
        $failingRecipient->assignRole($role);
        $successfulRecipient = User::factory()->create();
        $successfulRecipient->assignRole($role);
        $actor = User::factory()->create();

        DB::transaction(function () use (
            $actor,
            $failingRecipient,
            $successfulRecipient
        ): void {
            $actor->update(['first_name' => 'Committed']);

            app(NotificationRecipientService::class)->notifyUsersWithPermission(
                'review workflow items',
                fn (User $recipient): Notification => $recipient->is($failingRecipient)
                    ? new class extends Notification {
                        public function via(object $notifiable): array
                        {
                            return ['database'];
                        }

                        public function toDatabase(object $notifiable): array
                        {
                            throw new RuntimeException('Simulated notification persistence failure.');
                        }
                    }
                    : new AdminResponseNotification(
                        'Workflow item submitted',
                        'A workflow item is awaiting review.',
                        event: 'workflow_item.submitted'
                    )
            );
        });

        $this->assertSame('Committed', $actor->fresh()->first_name);
        $this->assertSame(0, $failingRecipient->notifications()->count());
        $this->assertSame(1, $successfulRecipient->notifications()->count());
    }
}
