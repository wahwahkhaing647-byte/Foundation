<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Donation;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAccountStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_user_status_and_inactive_accounts_cannot_sign_in(): void
    {
        $admin = $this->adminUser();
        $user = User::factory()->create(['is_active' => true]);
        $listUrl = route('role.users.index', ['roleSlug' => 'status-admin']);
        $showUrl = route('role.users.show', ['roleSlug' => 'status-admin', 'user' => $user]);
        $statusUrl = route('role.users.status', ['roleSlug' => 'status-admin', 'user' => $user]);

        $this->actingAs($admin)
            ->get($listUrl)
            ->assertOk()
            ->assertSee('Account status')
            ->assertSee('bg-emerald-50', false)
            ->assertDontSee('Deactivate')
            ->assertDontSee('Activate')
            ->assertDontSee('Are you sure you want to deactivate this user?');

        $this->get($showUrl)
            ->assertOk()
            ->assertSee('Account status')
            ->assertSee('Active')
            ->assertSee('Deactivate')
            ->assertSee('Are you sure you want to deactivate this user? They will no longer be able to log in.', false)
            ->assertDontSee('Delete</button>', false);

        $this->patch($statusUrl, ['is_active' => 0])
            ->assertRedirect($showUrl)
            ->assertSessionHas('success', 'User account deactivated.');

        $this->assertFalse($user->fresh()->is_active);

        $this->get($listUrl)
            ->assertOk()
            ->assertSee('bg-rose-50', false)
            ->assertSee('Inactive')
            ->assertDontSee('Activate')
            ->assertDontSee('Deactivate')
            ->assertDontSee('Are you sure you want to activate this user?');

        $this->get($showUrl)
            ->assertOk()
            ->assertSee('Inactive')
            ->assertSee('Activate');

        $this->post('/logout');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->actingAs($admin);

        $this->patch($statusUrl, ['is_active' => 1])
            ->assertRedirect($showUrl)
            ->assertSessionHas('success', 'User account activated.');

        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_users_without_management_permission_and_self_cannot_change_status(): void
    {
        $admin = $this->adminUser();
        $target = User::factory()->create();
        $unprivilegedRole = Role::query()->create([
            'name' => 'status-reader',
            'guard_name' => 'web',
        ]);
        $unprivilegedUser = User::factory()->create();
        $unprivilegedUser->assignRole($unprivilegedRole);
        $statusUrl = route('role.users.status', ['roleSlug' => 'status-reader', 'user' => $target]);

        $this->actingAs($unprivilegedUser)
            ->patch($statusUrl, ['is_active' => 0])
            ->assertForbidden();

        $selfStatusUrl = route('role.users.status', ['roleSlug' => 'status-admin', 'user' => $admin]);
        $this->actingAs($admin)
            ->patch($selfStatusUrl, ['is_active' => 0])
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_deactivation_preserves_donations_assistance_applications_and_activity_history(): void
    {
        [$project, $donationStatus, $applicationStatus] = $this->financialFixture();
        $admin = $this->adminUser();
        $user = User::factory()->create();
        $donation = Donation::query()->create([
            'user_id' => $user->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '25.00',
            'status_id' => $donationStatus->getKey(),
            'donated_at' => now(),
        ]);
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => $user->getKey(),
            'status_id' => $applicationStatus->getKey(),
            'requested_amount' => '25.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '123 Example Street',
            'family_member_count' => 2,
            'reason' => 'Education costs.',
        ]);
        $activity = ActivityLog::query()->create([
            'user_id' => $user->getKey(),
            'action' => 'Submitted',
            'module' => 'Donations',
            'description' => 'Donation submitted.',
        ]);

        $this->actingAs($admin)
            ->patch(route('role.users.status', ['roleSlug' => 'status-admin', 'user' => $user]), ['is_active' => 0])
            ->assertRedirect(route('role.users.show', ['roleSlug' => 'status-admin', 'user' => $user]));

        $this->assertDatabaseHas('users', ['id' => $user->getKey(), 'is_active' => false]);
        $this->assertDatabaseHas('donations', ['id' => $donation->getKey(), 'user_id' => $user->getKey()]);
        $this->assertDatabaseHas('financial_assistance_applications', [
            'id' => $application->getKey(),
            'user_id' => $user->getKey(),
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'id' => $activity->getKey(),
            'user_id' => $user->getKey(),
        ]);
    }

    private function financialFixture(): array
    {
        $project = Project::factory()->create();
        $paymentStatuses = MasterDataCategory::query()->create([
            'key' => 'payment-status',
            'name' => 'Payment Status',
            'is_active' => true,
        ]);
        $donationStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $paymentStatuses->getKey(),
            'key' => 'received',
            'value' => 'Received',
            'label' => 'Received',
            'is_active' => true,
        ]);
        $applicationStatuses = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Status',
            'is_active' => true,
        ]);
        $applicationStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $applicationStatuses->getKey(),
            'key' => 'pending',
            'value' => 'Pending',
            'label' => 'Pending',
            'is_active' => true,
        ]);

        return [$project, $donationStatus, $applicationStatus];
    }

    public function test_inactive_accounts_cannot_sign_in_through_the_api(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_active' => false])->save();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertUnauthorized();
    }

    public function test_inactive_accounts_cannot_access_protected_web_or_api_features(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user->fresh())
            ->get(route('profile.edit'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->withoutMiddleware(Authenticate::class)
            ->actingAs($user->fresh())
            ->getJson('/api/v1/organizations')
            ->assertUnauthorized();
    }

    private function adminUser(): User
    {
        $permission = Permission::query()->create([
            'name' => 'manage users',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->create([
            'name' => 'status-admin',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole($role);

        return $admin;
    }
}
