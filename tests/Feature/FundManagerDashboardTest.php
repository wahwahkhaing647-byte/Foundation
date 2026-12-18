<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FundManagerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_fund_manager_without_project_access_can_still_view_fund_summary(): void
    {
        $role = Role::query()->create([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(Permission::query()->create([
            'name' => 'view funds',
            'guard_name' => 'web',
        ]));
        $manager = User::factory()->create();
        $manager->assignRole($role);

        $this->actingAs($manager)
            ->get(route('role.dashboard', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('Fund Overview')
            ->assertDontSee('Project Management &amp; Live Initiatives', false);
    }

    public function test_fund_manager_dashboard_shows_permission_aware_operational_metrics(): void
    {
        $role = Role::query()->create([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(collect([
            'view funds',
            'view payments',
            'view projects',
            'view categories',
            'review assistance applications',
        ])->map(static fn (string $name): Permission => Permission::query()->create([
            'name' => $name,
            'guard_name' => 'web',
        ])));

        $manager = User::factory()->create();
        $manager->assignRole($role);
        $category = Category::factory()->create(['name' => 'Emergency Support']);
        $activeProject = Project::factory()
            ->for($category)
            ->withStatus('active')
            ->create(['name' => 'Emergency Home Repair Grants']);
        $pendingProject = Project::factory()
            ->for($category)
            ->withStatus('pending')
            ->create(['name' => 'Pending Community Project']);

        $paymentStatusCategory = MasterDataCategory::query()->create([
            'key' => 'payment-status',
            'name' => 'Payment Status',
            'is_active' => true,
        ]);
        $receivedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $paymentStatusCategory->getKey(),
            'key' => 'received',
            'value' => 'Received',
            'label' => 'Received',
            'is_active' => true,
        ]);
        $donation = Donation::query()->create([
            'user_id' => User::factory()->create()->getKey(),
            'project_id' => $activeProject->getKey(),
            'amount' => '1500.00',
            'status_id' => $receivedStatus->getKey(),
            'donated_at' => now(),
        ]);
        DonationPayment::query()->create([
            'donation_id' => $donation->getKey(),
            'amount' => '1500.00',
            'method' => 'cash',
            'status_id' => $receivedStatus->getKey(),
        ]);

        $applicationStatusCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $pendingStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $applicationStatusCategory->getKey(),
            'key' => 'pending',
            'value' => 'Pending',
            'label' => 'Pending',
            'is_active' => true,
        ]);
        $approvedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $applicationStatusCategory->getKey(),
            'key' => 'approved',
            'value' => 'Approved',
            'label' => 'Approved',
            'is_active' => true,
        ]);

        FinancialAssistanceApplication::query()->create([
            'project_id' => $pendingProject->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $pendingStatus->getKey(),
            'requested_amount' => '300.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '123 Example Street',
            'family_member_count' => 2,
            'reason' => 'Emergency support.',
        ]);
        FinancialAssistanceApplication::query()->create([
            'project_id' => $activeProject->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $approvedStatus->getKey(),
            'requested_amount' => '200.00',
            'approved_amount' => '200.00',
            'disbursed_at' => now(),
            'contact_phone' => '+1 555 0101',
            'home_address' => '456 Example Street',
            'family_member_count' => 3,
            'reason' => 'School supplies.',
        ]);

        $this->actingAs($manager)
            ->get(route('role.dashboard', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('Quick Overview')
            ->assertSee('Total Donations')
            ->assertSee('verified payment')
            ->assertSee('Assistance Approved')
            ->assertSee('Fund Overview')
            ->assertSee('Reserved Amount')
            ->assertSee('Project Status &amp; Activity', false)
            ->assertSee('System Activity &amp; Quick Stats', false)
            ->assertSee('Pending Approvals')
            ->assertSee('Project Management &amp; Live Initiatives', false)
            ->assertSee('MMK 1,500.00')
            ->assertSee('MMK 200.00')
            ->assertSee('Emergency Home Repair Grants')
            ->assertSee('donation')
            ->assertSee('application')
            ->assertDontSee('System Overview');
    }
}
