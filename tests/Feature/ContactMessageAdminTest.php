<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AdminResponseNotification;
use Database\Seeders\FoundationRbacSeeder;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactMessageAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            FoundationRbacSeeder::class,
            MasterDataCategorySeeder::class,
            MasterDataItemSeeder::class,
        ]);
    }

    public function test_super_admin_can_access_contact_message_list_and_details(): void
    {
        $superAdmin = $this->userForRole('super-admin');
        $message = $this->createGuestMessage('General Visitor', 'guest@example.test');

        $this->actingAs($superAdmin)
            ->get(route('role.contact-messages.index', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Contact Messages')
            ->assertSee('General Visitor')
            ->assertSee('guest@example.test');

        $this->actingAs($superAdmin)
            ->get(route('role.contact-messages.show', [
                'roleSlug' => 'super-admin',
                'contactMessage' => $message->id,
            ]))
            ->assertOk()
            ->assertSee('General Visitor')
            ->assertSee('guest@example.test')
            ->assertSee('Please contact me.');
    }

    public function test_non_super_admin_and_guest_cannot_access_contact_message_pages(): void
    {
        $assistanceAdmin = $this->userForRole('assistance-admin');
        $fundManager = $this->userForRole('fund-manager');
        $normalUser = $this->userForRole('user');
        $message = $this->createGuestMessage();

        $this->get(route('role.contact-messages.index', ['roleSlug' => 'super-admin']))
            ->assertRedirect(route('login'));

        foreach ([$assistanceAdmin, $fundManager, $normalUser] as $user) {
            $this->actingAs($user)
                ->get(route('role.contact-messages.index', ['roleSlug' => 'super-admin']))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('role.contact-messages.show', [
                    'roleSlug' => 'super-admin',
                    'contactMessage' => $message->id,
                ]))
                ->assertForbidden();
        }
    }

    public function test_list_searches_sender_name_and_email(): void
    {
        $superAdmin = $this->userForRole('super-admin');
        $this->createGuestMessage('Alpha Sender', 'alpha@example.test');
        $this->createGuestMessage('Beta Sender', 'beta@example.test');

        $base = route('role.contact-messages.index', ['roleSlug' => 'super-admin']);

        $this->actingAs($superAdmin)
            ->get($base . '?search=Alpha')
            ->assertOk()
            ->assertSee('Alpha Sender')
            ->assertDontSee('Beta Sender');

        $this->actingAs($superAdmin)
            ->get($base . '?search=beta%40example.test')
            ->assertOk()
            ->assertSee('Beta Sender')
            ->assertDontSee('Alpha Sender');
    }

    public function test_list_filters_by_status_and_date_range(): void
    {
        $superAdmin = $this->userForRole('super-admin');
        $newStatus = $this->contactStatus('new');
        $closedStatus = $this->contactStatus('closed');

        $newMessage = $this->createGuestMessage('New Sender');
        $closedMessage = $this->createGuestMessage('Closed Sender');
        $closedMessage->forceFill(['status_id' => $closedStatus->id])->save();
        $newMessage->forceFill(['created_at' => '2026-12-01 10:00:00'])->save();
        $closedMessage->forceFill(['created_at' => '2026-12-15 10:00:00'])->save();

        $base = route('role.contact-messages.index', ['roleSlug' => 'super-admin']);

        $this->actingAs($superAdmin)
            ->get($base . '?status_id=' . $closedStatus->id)
            ->assertOk()
            ->assertSee('Closed Sender')
            ->assertDontSee('New Sender');

        $this->actingAs($superAdmin)
            ->get($base . '?status_id=' . $newStatus->id)
            ->assertOk()
            ->assertSee('New Sender')
            ->assertDontSee('Closed Sender');

        $this->actingAs($superAdmin)
            ->get($base . '?from=2026-12-10&to=2026-12-16')
            ->assertOk()
            ->assertSee('Closed Sender')
            ->assertDontSee('New Sender');
    }

    public function test_pagination_preserves_search_and_status_filters(): void
    {
        $superAdmin = $this->userForRole('super-admin');
        $newStatus = $this->contactStatus('new');

        for ($index = 1; $index <= 12; $index++) {
            $this->createGuestMessage(
                "Matching Sender {$index}",
                "matching{$index}@example.test"
            );
        }

        $response = $this->actingAs($superAdmin)
            ->get(route('role.contact-messages.index', [
                'roleSlug' => 'super-admin',
                'search' => 'Matching',
                'status_id' => $newStatus->id,
                'per_page' => 10,
            ]))
            ->assertOk()
            ->assertSee('Matching Sender');

        $response->assertSee('search=Matching', false)
            ->assertSee('status_id=' . $newStatus->id, false);
        $this->assertTrue($response->baseResponse->getContent() !== '');
    }

    public function test_guest_and_authenticated_sender_information_displays_correctly(): void
    {
        $superAdmin = $this->userForRole('super-admin');
        $authenticated = User::factory()->create([
            'first_name' => 'Authenticated',
            'last_name' => 'Sender',
            'email' => 'authenticated@example.test',
        ]);

        $guestMessage = $this->createGuestMessage('Guest Sender', 'guest-display@example.test');
        $authenticatedMessage = $this->createAuthenticatedMessage($authenticated);

        $this->actingAs($superAdmin)
            ->get(route('role.contact-messages.index', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Guest Sender')
            ->assertSee('guest-display@example.test')
            ->assertSee('Authenticated Sender')
            ->assertSee('authenticated@example.test');

        $this->actingAs($superAdmin)
            ->get(route('role.contact-messages.show', [
                'roleSlug' => 'super-admin',
                'contactMessage' => $authenticatedMessage->id,
            ]))
            ->assertOk()
            ->assertSee('Authenticated Sender')
            ->assertSee('authenticated@example.test');

        $this->actingAs($superAdmin)
            ->get(route('role.contact-messages.show', [
                'roleSlug' => 'super-admin',
                'contactMessage' => $guestMessage->id,
            ]))
            ->assertOk()
            ->assertSee('Guest Sender')
            ->assertSee('guest-display@example.test');
    }

    public function test_super_admin_can_update_valid_contact_message_statuses(): void
    {
        $superAdmin = $this->userForRole('super-admin');
        $message = $this->createGuestMessage();
        $showUrl = route('role.contact-messages.show', [
            'roleSlug' => 'super-admin',
            'contactMessage' => $message->id,
        ]);

        $this->actingAs($superAdmin)
            ->from($showUrl)
            ->patch(route('role.contact-messages.status.update', [
                'roleSlug' => 'super-admin',
                'contactMessage' => $message->id,
            ]), [
                'status_id' => $this->contactStatus('in-progress')->id,
            ])
            ->assertRedirect($showUrl)
            ->assertSessionHas('success');

        $message->refresh();
        $this->assertSame('in-progress', $message->status->key);
        $this->assertNull($message->reviewed_at);

        $this->actingAs($superAdmin)
            ->from($showUrl)
            ->patch(route('role.contact-messages.status.update', [
                'roleSlug' => 'super-admin',
                'contactMessage' => $message->id,
            ]), [
                'status_id' => $this->contactStatus('reviewed')->id,
            ])
            ->assertRedirect($showUrl)
            ->assertSessionHas('success');

        $message->refresh();
        $this->assertSame('reviewed', $message->status->key);
        $this->assertSame($superAdmin->id, $message->reviewed_by);
        $this->assertNotNull($message->reviewed_at);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'Status Updated',
            'module' => 'Contact Message',
            'subject_type' => $message->getMorphClass(),
            'subject_id' => $message->id,
        ]);

        $firstReviewId = $message->reviewed_by;
        $firstReviewAt = $message->reviewed_at;

        $this->actingAs($superAdmin)
            ->from($showUrl)
            ->patch(route('role.contact-messages.status.update', [
                'roleSlug' => 'super-admin',
                'contactMessage' => $message->id,
            ]), [
                'status_id' => $this->contactStatus('closed')->id,
            ])
            ->assertRedirect($showUrl)
            ->assertSessionHas('success');

        $message->refresh();
        $this->assertSame('closed', $message->status->key);
        $this->assertSame($firstReviewId, $message->reviewed_by);
        $this->assertTrue($message->reviewed_at->equalTo($firstReviewAt));

        $this->actingAs($superAdmin)
            ->get($showUrl)
            ->assertOk()
            ->assertDontSee('name="status_id"', false)
            ->assertSee('cannot be reopened');
    }

    public function test_status_updates_notify_only_authenticated_senders(): void
    {
        $superAdmin = $this->userForRole('super-admin');
        $sender = User::factory()->create();
        $authenticatedMessage = $this->createAuthenticatedMessage($sender);
        $guestMessage = $this->createGuestMessage();

        foreach ([$authenticatedMessage, $guestMessage] as $message) {
            $this->actingAs($superAdmin)
                ->patch(route('role.contact-messages.status.update', [
                    'roleSlug' => 'super-admin',
                    'contactMessage' => $message->id,
                ]), [
                    'status_id' => $this->contactStatus('in-progress')->id,
                ])
                ->assertSessionHasNoErrors();
        }

        $notification = $sender->notifications()->firstOrFail();
        $this->assertSame(AdminResponseNotification::class, $notification->type);
        $this->assertSame(
            'Contact message status updated',
            $notification->data['title']
        );
        $this->assertSame(
            'Your contact message status is now In Progress.',
            $notification->data['message']
        );
        $this->assertSame(1, $sender->notifications()->count());
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_failed_status_update_does_not_create_a_notification(): void
    {
        $superAdmin = $this->userForRole('super-admin');
        $sender = User::factory()->create();
        $message = $this->createAuthenticatedMessage($sender);

        $this->actingAs($superAdmin)
            ->patch(route('role.contact-messages.status.update', [
                'roleSlug' => 'super-admin',
                'contactMessage' => $message->id,
            ]), [
                'status_id' => $this->contactStatus('closed')->id,
            ])
            ->assertSessionHasErrors('status_id');

        $this->assertSame(0, $sender->notifications()->count());
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_unauthorized_roles_cannot_update_contact_message_status(): void
    {
        $message = $this->createGuestMessage();
        $targetStatus = $this->contactStatus('in-progress');
        $updateUrl = route('role.contact-messages.status.update', [
            'roleSlug' => 'super-admin',
            'contactMessage' => $message->id,
        ]);

        $this->patch($updateUrl, ['status_id' => $targetStatus->id])
            ->assertRedirect(route('login'));

        foreach (['assistance-admin', 'fund-manager', 'user'] as $roleName) {
            $user = $this->userForRole($roleName);
            $this->actingAs($user)
                ->patch($updateUrl, ['status_id' => $targetStatus->id])
                ->assertForbidden();
        }

        $message->refresh();
        $this->assertSame('new', $message->status->key);
    }

    public function test_invalid_repeated_and_closed_status_transitions_are_rejected(): void
    {
        $superAdmin = $this->userForRole('super-admin');
        $newMessage = $this->createGuestMessage('Invalid Transition');
        $newUpdateUrl = route('role.contact-messages.status.update', [
            'roleSlug' => 'super-admin',
            'contactMessage' => $newMessage->id,
        ]);

        $this->actingAs($superAdmin)
            ->from(route('role.contact-messages.show', [
                'roleSlug' => 'super-admin',
                'contactMessage' => $newMessage->id,
            ]))
            ->patch($newUpdateUrl, [
                'status_id' => $this->contactStatus('closed')->id,
            ])
            ->assertSessionHasErrors('status_id');

        $this->actingAs($superAdmin)
            ->patch($newUpdateUrl, [
                'status_id' => $this->contactStatus('new')->id,
            ])
            ->assertSessionHasErrors('status_id');

        $closedMessage = $this->createGuestMessage('Closed Transition');
        $closedMessage->forceFill([
            'status_id' => $this->contactStatus('closed')->id,
        ])->save();
        $closedUpdateUrl = route('role.contact-messages.status.update', [
            'roleSlug' => 'super-admin',
            'contactMessage' => $closedMessage->id,
        ]);

        $this->actingAs($superAdmin)
            ->patch($closedUpdateUrl, [
                'status_id' => $this->contactStatus('in-progress')->id,
            ])
            ->assertSessionHasErrors('status_id');

        $newMessage->refresh();
        $closedMessage->refresh();
        $this->assertSame('new', $newMessage->status->key);
        $this->assertSame('closed', $closedMessage->status->key);
    }

    public function test_client_review_tracking_fields_are_ignored_and_inactive_statuses_rejected(): void
    {
        $superAdmin = $this->userForRole('super-admin');
        $message = $this->createGuestMessage('Tracking Fields');
        $forgedReviewer = $this->userForRole('assistance-admin');
        $updateUrl = route('role.contact-messages.status.update', [
            'roleSlug' => 'super-admin',
            'contactMessage' => $message->id,
        ]);

        $this->actingAs($superAdmin)
            ->patch($updateUrl, [
                'status_id' => $this->contactStatus('reviewed')->id,
                'reviewed_by' => $forgedReviewer->id,
                'reviewed_at' => '2000-01-01 00:00:00',
            ])
            ->assertSessionHasErrors(['reviewed_by', 'reviewed_at']);

        $inactiveStatus = $this->contactStatus('in-progress');
        $inactiveStatus->update(['is_active' => false]);

        $this->actingAs($superAdmin)
            ->patch($updateUrl, [
                'status_id' => $inactiveStatus->id,
            ])
            ->assertSessionHasErrors('status_id');

        $message->refresh();
        $this->assertSame('new', $message->status->key);
        $this->assertNull($message->reviewed_by);
        $this->assertNull($message->reviewed_at);
    }

    private function userForRole(string $roleName): User
    {
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function contactStatus(string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()
            ->where('key', 'contact-message-status')
            ->firstOrFail();

        return MasterDataItem::query()
            ->where('master_data_category_id', $category->id)
            ->where('key', $key)
            ->firstOrFail();
    }

    private function createGuestMessage(
        string $name = 'Guest Sender',
        string $email = 'guest@example.test'
    ): ContactMessage {
        $status = $this->contactStatus('new');

        $message = new ContactMessage();
        $message->forceFill([
            'visitor_name' => $name,
            'visitor_email' => $email,
            'status_id' => $status->id,
            'message' => 'Please contact me.',
            'user_id' => null,
        ]);
        $message->save();

        return $message;
    }

    private function createAuthenticatedMessage(User $user): ContactMessage
    {
        $status = $this->contactStatus('new');

        $message = new ContactMessage();
        $message->forceFill([
            'user_id' => $user->id,
            'visitor_name' => $user->name,
            'visitor_email' => $user->email,
            'status_id' => $status->id,
            'message' => 'Authenticated message content.',
        ]);
        $message->save();

        return $message;
    }
}
