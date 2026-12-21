<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\users;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserFinancialHistoryDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_delete_a_user_with_donation_or_assistance_history(): void
    {
        [$project, $donationStatus, $applicationStatus] = $this->financialFixture();
        $admin = $this->adminUser();
        $applicant = User::factory()->create();
        $donation = $this->donation($applicant, $project, $donationStatus);
        $application = $this->application($applicant, $project, $applicationStatus);
        $showUrl = route('role.users.show', ['roleSlug' => 'deletion-admin', 'user' => $applicant]);

        $this->actingAs($admin)
            ->from($showUrl)
            ->delete(route('role.users.destroy', ['roleSlug' => 'deletion-admin', 'user' => $applicant]))
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors([
                'deletion' => users::FINANCIAL_HISTORY_DELETION_MESSAGE,
            ]);

        $this->get($showUrl)
            ->assertOk()
            ->assertSee(users::FINANCIAL_HISTORY_DELETION_MESSAGE);

        $this->assertDatabaseHas('users', ['id' => $applicant->getKey()]);
        $this->assertDatabaseHas('donations', ['id' => $donation->getKey(), 'user_id' => $applicant->getKey()]);
        $this->assertDatabaseHas('financial_assistance_applications', [
            'id' => $application->getKey(),
            'user_id' => $applicant->getKey(),
        ]);

        $donorOnly = User::factory()->create();
        $donationOnlyRecord = $this->donation($donorOnly, $project, $donationStatus);
        $donorOnlyShowUrl = route('role.users.show', ['roleSlug' => 'deletion-admin', 'user' => $donorOnly]);
        $this->actingAs($admin)
            ->from($donorOnlyShowUrl)
            ->delete(route('role.users.destroy', ['roleSlug' => 'deletion-admin', 'user' => $donorOnly]))
            ->assertRedirect($donorOnlyShowUrl)
            ->assertSessionHasErrors([
                'deletion' => users::FINANCIAL_HISTORY_DELETION_MESSAGE,
            ]);
        $this->assertDatabaseHas('donations', [
            'id' => $donationOnlyRecord->getKey(),
            'user_id' => $donorOnly->getKey(),
        ]);
    }

    public function test_self_service_cannot_delete_an_account_with_assistance_history(): void
    {
        [$project, , $applicationStatus] = $this->financialFixture();
        $applicant = User::factory()->create();
        $application = $this->application($applicant, $project, $applicationStatus);

        $this->actingAs($applicant)
            ->from(route('profile.edit'))
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrorsIn('userDeletion', [
                'deletion' => users::FINANCIAL_HISTORY_DELETION_MESSAGE,
            ]);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee(users::FINANCIAL_HISTORY_DELETION_MESSAGE);

        $this->assertDatabaseHas('users', ['id' => $applicant->getKey()]);
        $this->assertDatabaseHas('financial_assistance_applications', [
            'id' => $application->getKey(),
            'user_id' => $applicant->getKey(),
        ]);
    }

    public function test_accounts_without_financial_history_can_still_be_deleted(): void
    {
        $admin = $this->adminUser();
        $adminDeletedUser = User::factory()->create();

        $this->actingAs($admin)
            ->delete(route('role.users.destroy', [
                'roleSlug' => 'deletion-admin',
                'user' => $adminDeletedUser,
            ]))
            ->assertRedirect(route('role.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $adminDeletedUser->getKey()]);

        $selfDeletedUser = User::factory()->create();
        $this->actingAs($selfDeletedUser)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect('/');

        $this->assertDatabaseMissing('users', ['id' => $selfDeletedUser->getKey()]);
    }

    public function test_assistance_applicant_foreign_key_blocks_direct_user_deletion(): void
    {
        [$project, , $applicationStatus] = $this->financialFixture();
        $applicant = User::factory()->create();
        $this->application($applicant, $project, $applicationStatus);

        $this->expectException(QueryException::class);

        $applicant->delete();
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

    private function donation(User $user, Project $project, MasterDataItem $status): Donation
    {
        return Donation::query()->create([
            'user_id' => $user->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '25.00',
            'status_id' => $status->getKey(),
            'donated_at' => now(),
        ]);
    }

    private function application(User $user, Project $project, MasterDataItem $status): FinancialAssistanceApplication
    {
        return FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => $user->getKey(),
            'status_id' => $status->getKey(),
            'requested_amount' => '25.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '123 Example Street',
            'family_member_count' => 2,
            'reason' => 'Education costs.',
        ]);
    }

    private function adminUser(): User
    {
        $permission = Permission::query()->create([
            'name' => 'manage users',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->create([
            'name' => 'deletion-admin',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $admin = User::factory()->create();
        $admin->assignRole($role);

        return $admin;
    }
}
