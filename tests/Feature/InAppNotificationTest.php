<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AdminResponseNotification;
use App\Notifications\AssistanceAdminApprovedNotification;
use App\Notifications\FundManagerApprovedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_notifications_are_paginated_and_read_actions_keep_the_current_page(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 6) as $number) {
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
            ->assertSee('Showing 1 to 3 of 6 notifications')
            ->assertSee('Notification 6')
            ->assertSee('Notification 4')
            ->assertDontSee('Notification 3')
            ->assertSee('page=2', false);

        $notification = $user->notifications()
            ->where('data->title', 'Notification 3')
            ->firstOrFail();

        $this->actingAs($user)
            ->get(route('notifications.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Showing 4 to 6 of 6 notifications')
            ->assertSee('Notification 3')
            ->assertDontSee('Notification 6');

        $this->patch(route('notifications.read', $notification->id), ['page' => 2])
            ->assertRedirect(route('notifications.index', ['page' => 2]));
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
        $userRole = Role::query()->create([
            'name' => 'user',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole([$userRole, $fundManagerRole]);
        $user->notify(new FundManagerApprovedNotification);
        $notification = $user->notifications()->firstOrFail();
        $notificationData = $notification->data;
        $notificationData['action_url'] = route('login');
        unset($notificationData['action_method']);
        $notification->update(['data' => $notificationData]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="reauthenticate" value="1"', false)
            ->assertSee('type="submit"', false);

        $this->post(route('logout'), ['reauthenticate' => '1'])
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertRedirect(route('role.dashboard', ['roleSlug' => 'fund-manager']));
    }

    public function test_assistance_admin_action_reauthenticates_and_lands_on_the_assistance_admin_dashboard(): void
    {
        $assistanceAdminRole = Role::query()->create([
            'name' => 'assistance-admin',
            'guard_name' => 'web',
        ]);
        $assistanceAdminRole->givePermissionTo(Permission::query()->create([
            'name' => 'review assistance applications',
            'guard_name' => 'web',
        ]));
        $userRole = Role::query()->create([
            'name' => 'user',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole([$userRole, $assistanceAdminRole]);
        $user->notify(new AssistanceAdminApprovedNotification);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Assistance Admin Application Approved!')
            ->assertSee('role="dialog"', false)
            ->assertSee('Log in to your Assistance Admin account')
            ->assertSee('To access the Assistance Admin Dashboard, log out now.')
            ->assertSee('Cancel')
            ->assertSee('Log out and continue')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="reauthenticate" value="1"', false)
            ->assertSee('type="submit"', false);

        $this->post(route('logout'), ['reauthenticate' => '1'])
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertRedirect(route('role.dashboard', ['roleSlug' => 'assistance-admin']));

        $this->get(route('role.dashboard', ['roleSlug' => 'assistance-admin']))
            ->assertOk()
            ->assertSee('System Overview');
    }

    public function test_super_admin_workspace_does_not_show_the_user_navbar_notification_bell(): void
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

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertDontSee('href="'.route('notifications.index').'"', false);
    }
}
