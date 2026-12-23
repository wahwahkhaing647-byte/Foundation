<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AdminResponseNotification;
use App\Notifications\AssistanceAdminApprovedNotification;
use App\Notifications\FundManagerApprovedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class InAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_view_and_mark_only_their_own_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $user->notify(new FundManagerApprovedNotification);
        $otherNotification = $otherUser->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'private-test-notification',
            'data' => ['title' => 'Another user private notification'],
        ]);
        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Fund Manager Application Approved!')
            ->assertDontSee('Another user private notification')
            ->assertSee('Notifications, 1 unread')
            ->assertSee('href="'.route('notifications.index').'"', false);

        $this->actingAs($otherUser)
            ->patch(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);

        $this->actingAs($user)
            ->patch(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('success', 'Notification marked as read.');

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_notifications_page_requires_authentication(): void
    {
        $this->get(route('notifications.index'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_response_notification_renders_its_message_and_action_link(): void
    {
        $user = User::factory()->create();
        $user->notify(new AdminResponseNotification(
            'Application rejected',
            'Please update the missing information.',
            route('role-applications.index')
        ));

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Application rejected')
            ->assertSee('Please update the missing information.')
            ->assertSee('href="'.route('role-applications.index').'"', false);
    }

    public function test_notifications_can_be_filtered_by_all_and_unread_and_show_distinct_empty_states(): void
    {
        $user = User::factory()->create();
        $readNotification = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test-notification',
            'data' => ['title' => 'Previously read update'],
            'read_at' => now(),
        ]);
        $unreadNotification = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test-notification',
            'data' => ['title' => 'New unread update'],
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index', ['filter' => 'all']))
            ->assertOk()
            ->assertSee('Previously read update')
            ->assertSee('New unread update')
            ->assertSee('aria-current="page"', false);

        $this->get(route('notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertSee('New unread update')
            ->assertDontSee('Previously read update')
            ->assertSee('Unread');

        $unreadNotification->markAsRead();

        $this->get(route('notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertSee('You are all caught up')
            ->assertSee('There are no unread notifications.');

        $readNotification->delete();
        $unreadNotification->delete();

        $this->get(route('notifications.index', ['filter' => 'all']))
            ->assertOk()
            ->assertSee('No notifications yet')
            ->assertSee('New account updates will appear here.');
    }

    public function test_mark_all_as_read_updates_only_the_authenticated_users_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $userUnread = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test-notification',
            'data' => ['title' => 'My unread update'],
        ]);
        $userRead = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test-notification',
            'data' => ['title' => 'My read update'],
            'read_at' => now(),
        ]);
        $otherUnread = $otherUser->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test-notification',
            'data' => ['title' => 'Another users unread update'],
        ]);

        $this->actingAs($user)
            ->patch(route('notifications.read-all'), ['filter' => 'unread'])
            ->assertRedirect(route('notifications.index', ['filter' => 'unread']))
            ->assertSessionHas('success', 'All notifications marked as read.');

        $this->assertNotNull($userUnread->fresh()->read_at);
        $this->assertNotNull($userRead->fresh()->read_at);
        $this->assertNull($otherUnread->fresh()->read_at);

        $this->get(route('notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertSee('You are all caught up');
    }

    public function test_users_can_clear_only_their_read_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $userRead = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test-notification',
            'data' => ['title' => 'My read update'],
            'read_at' => now(),
        ]);
        $userUnread = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test-notification',
            'data' => ['title' => 'My unread update'],
        ]);
        $otherRead = $otherUser->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test-notification',
            'data' => ['title' => 'Another users read update'],
            'read_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertSee('Clear read')
            ->assertDontSee('My read update');

        $this->delete(route('notifications.clear-read', ['filter' => 'unread']))
            ->assertRedirect(route('notifications.index', ['filter' => 'unread']))
            ->assertSessionHas('success', 'Read notifications cleared. Pending role changes were kept.');

        $this->assertDatabaseMissing('notifications', ['id' => $userRead->getKey()]);
        $this->assertDatabaseHas('notifications', ['id' => $userUnread->getKey(), 'read_at' => null]);
        $this->assertDatabaseHas('notifications', ['id' => $otherRead->getKey()]);

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('Clear read');
    }

    public function test_notifications_are_paginated_and_read_actions_keep_the_current_page(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 12) as $number) {
            $createdAt = now()->addSeconds($number);
            $user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'test-notification',
                'data' => [
                    'title' => "Notification {$number}",
                    'message' => "Message {$number}",
                ],
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Showing 1 to 10 of 12 notifications')
            ->assertSee('Notification 12')
            ->assertSee('Notification 3')
            ->assertDontSee('Notification 2')
            ->assertSee('page=2', false);

        $notification = $user->notifications()
            ->where('data->title', 'Notification 2')
            ->firstOrFail();

        $this->actingAs($user)
            ->get(route('notifications.index', ['filter' => 'unread', 'page' => 2]))
            ->assertOk()
            ->assertSee('Showing 11 to 12 of 12 notifications')
            ->assertSee('Notification 2')
            ->assertDontSee('Notification 12');

        $this->patch(route('notifications.read', $notification->id), [
            'filter' => 'unread',
            'page' => 2,
        ])->assertRedirect(route('notifications.index', ['filter' => 'unread', 'page' => 2]));
    }

    public function test_external_notification_action_urls_are_not_rendered(): void
    {
        $user = User::factory()->create();
        $user->notify(new AdminResponseNotification(
            'External destination',
            'This action URL should be omitted.',
            'https://outside.example/sensitive'
        ));
        $user->notify(new AdminResponseNotification(
            'Protocol-relative destination',
            'This action URL should also be omitted.',
            '//outside.example/sensitive'
        ));
        $user->notify(new AdminResponseNotification(
            'Backslash destination',
            'This action URL should also be omitted.',
            '/\\outside.example/sensitive'
        ));

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('External destination')
            ->assertDontSee('href="https://outside.example/sensitive"', false)
            ->assertDontSee('action="https://outside.example/sensitive"', false)
            ->assertDontSee('href="//outside.example/sensitive"', false)
            ->assertDontSee('href="/\\outside.example/sensitive"', false);
    }

    public function test_direct_role_assignment_uses_a_signed_refresh_link_scoped_to_the_recipient(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $otherUser = User::factory()->create();
        $user->notify(new FundManagerApprovedNotification(directAssignment: true));
        $notification = $user->notifications()->firstOrFail();
        $actionUrl = $notification->data['action_url'];

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Fund Manager Role Assigned')
            ->assertSee('href="'.$actionUrl.'"', false)
            ->assertDontSee('name="reauthenticate" value="1"', false);

        $this->actingAs($otherUser)
            ->get($actionUrl)
            ->assertForbidden();

        $this->actingAs($user)
            ->get($actionUrl.'&forged=1')
            ->assertForbidden();

        $this->actingAs($user)
            ->get($actionUrl)
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->get($actionUrl)
            ->assertRedirect(route('login'));
    }

    public function test_notification_destination_still_enforces_its_own_authorization(): void
    {
        $user = User::factory()->create();
        $user->notify(new AdminResponseNotification(
            'Protected destination',
            'The destination must remain protected.',
            route('role-applications.index')
        ));

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('href="'.route('role-applications.index').'"', false);

        $this->get(route('role-applications.index'))
            ->assertForbidden();
    }

    public function test_fund_manager_action_reauthenticates_and_lands_on_the_fund_manager_dashboard(): void
    {
        $fundManagerRole = Role::query()->create([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $fundManagerRole->givePermissionTo(Permission::query()->create([
            'name' => 'view funds',
            'guard_name' => 'web',
        ]));
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($fundManagerRole);
        $user->notify(new FundManagerApprovedNotification);
        $notification = $user->notifications()->firstOrFail();
        $notificationData = $notification->data;
        $notificationData['action_url'] = route('login');
        unset($notificationData['action_method']);
        $notification->update(['data' => $notificationData]);
        $refreshUrl = URL::signedRoute(
            'role-assignment.refresh',
            ['user' => $user->getKey()]
        );

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('href="'.$refreshUrl.'"', false)
            ->assertDontSee('name="reauthenticate" value="1"', false);

        $this->get($refreshUrl)
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('role.dashboard', ['roleSlug' => 'fund-manager']));

        $this->get(route('home'))
            ->assertRedirect(route('role.dashboard', ['roleSlug' => 'fund-manager']));
    }

    public function test_assistance_admin_action_reauthenticates_and_lands_on_the_assistance_admin_dashboard(): void
    {
        $assistanceAdminRole = Role::query()->firstOrCreate([
            'name' => 'assistant-admin',
            'guard_name' => 'web',
        ]);
        $assistanceAdminRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'review assistance applications',
            'guard_name' => 'web',
        ]));
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($assistanceAdminRole);
        $user->notify(new AssistanceAdminApprovedNotification);
        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Assistance Admin Application Approved!')
            ->assertSee('role="dialog"', false)
            ->assertSee('Log in to your Assistance Admin account')
            ->assertSee('To access the Assistance Admin Dashboard, log out now.')
            ->assertSee('Cancel')
            ->assertSee('Log out and continue')
            ->assertSee('href="'.$notification->data['action_url'].'"', false)
            ->assertDontSee('name="reauthenticate" value="1"', false);

        $this->get($notification->data['action_url'])
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('role.dashboard', ['roleSlug' => 'assistant-admin']));

        $this->get(route('home'))
            ->assertRedirect(route('role.dashboard', ['roleSlug' => 'assistant-admin']));

        $this->get(route('role.dashboard', ['roleSlug' => 'assistant-admin']))
            ->assertOk()
            ->assertSee('System Overview');
    }

    public function test_workspace_header_shows_the_signed_in_users_unread_notifications(): void
    {
        $role = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(Permission::query()->create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]));
        $user = User::factory()->create();
        $user->assignRole($role);
        $otherUser = User::factory()->create();
        $user->notify(new AdminResponseNotification(
            'Application updated',
            'Your application was reviewed.'
        ));
        $otherUser->notify(new AdminResponseNotification(
            'Private update',
            'This belongs to another account.'
        ));

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('aria-label="Notifications, 1 unread"', false)
            ->assertSee('href="'.route('role.notifications.index', ['roleSlug' => 'super-admin']).'"', false)
            ->assertDontSee('notificationsOpen');

        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)
            ->get(route('role.notifications.index', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Application updated')
            ->assertSee('Your application was reviewed.')
            ->assertSee('Workspace navigation')
            ->assertSee('action="'.route('role.notifications.read', [
                'roleSlug' => 'super-admin',
                'notification' => $notification->id,
            ]).'"', false)
            ->assertDontSee('Private update')
            ->assertDontSee('This belongs to another account.');

        $this->actingAs($user)
            ->patch(route('role.notifications.read', [
                'roleSlug' => 'super-admin',
                'notification' => $notification->id,
            ]))
            ->assertRedirect(route('role.notifications.index', ['roleSlug' => 'super-admin']));

        $user->notify(new AdminResponseNotification(
            'Another workspace update',
            'This one will be marked through the workspace action.'
        ));
        $workspaceNotification = $user->notifications()
            ->where('data->title', 'Another workspace update')
            ->firstOrFail();

        $this->actingAs($user)
            ->patch(route('role.notifications.read-all', ['roleSlug' => 'super-admin']), [
                'filter' => 'unread',
            ])
            ->assertRedirect(route('role.notifications.index', [
                'roleSlug' => 'super-admin',
                'filter' => 'unread',
            ]));

        $this->assertNotNull($workspaceNotification->fresh()->read_at);

        $this->actingAs($user)
            ->delete(route('role.notifications.clear-read', ['roleSlug' => 'super-admin']))
            ->assertRedirect(route('role.notifications.index', ['roleSlug' => 'super-admin']))
            ->assertSessionHas('success', 'Read notifications cleared. Pending role changes were kept.');

        $this->assertDatabaseMissing('notifications', ['id' => $workspaceNotification->getKey()]);
    }
}
