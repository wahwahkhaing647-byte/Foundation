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

class SuperAdminDashboardDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_dashboard_renders_live_metrics_finances_and_monthly_trend(): void
    {
        $role = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $permissions = collect([
            'manage users',
            'manage roles',
            'manage permissions',
            'view activity logs',
            'view categories',
            'view projects',
            'manage projects',
            'view funds',
            'review assistance applications',
            'review role applications',
        ])->map(static fn (string $name): Permission => Permission::query()->create([
            'name' => $name,
            'guard_name' => 'web',
        ]));
        $role->givePermissionTo($permissions);
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole($role);

        $category = Category::factory()->create(['name' => 'Emergency Support']);
        $month = now()->subMonth()->startOfMonth()->addDays(5);
        $project = Project::factory()
            ->for($category)
            ->withStatus('active')
            ->create([
                'name' => 'Community Recovery',
                'created_at' => $month,
                'updated_at' => $month,
            ]);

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
            'project_id' => $project->getKey(),
            'amount' => '12500.00',
            'status_id' => $receivedStatus->getKey(),
            'donated_at' => $month,
        ]);
        DonationPayment::query()->create([
            'donation_id' => $donation->getKey(),
            'amount' => '12500.00',
            'method' => 'cash',
            'status_id' => $receivedStatus->getKey(),
        ]);

        $applicationStatusCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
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
            'project_id' => $project->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $approvedStatus->getKey(),
            'requested_amount' => '2500.00',
            'approved_amount' => '2500.00',
            'disbursed_at' => $month,
            'contact_phone' => '+1 555 0100',
            'home_address' => '123 Example Street',
            'family_member_count' => 2,
            'reason' => 'Emergency support.',
        ]);
        FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $approvedStatus->getKey(),
            'requested_amount' => '1000.00',
            'approved_amount' => '1000.00',
            'contact_phone' => '+1 555 0101',
            'home_address' => '456 Example Street',
            'family_member_count' => 3,
            'reason' => 'School supplies.',
        ]);

        $this->actingAs($admin)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Super Admin Control Center')
            ->assertSee('Add New User')
            ->assertSee('System Logs')
            ->assertSee('Export Report')
            ->assertSee('Total Users')
            ->assertSee('Admin Accounts')
            ->assertSee('Active Projects')
            ->assertSee('Pending Applications')
            ->assertSee('Financial Overview')
            ->assertSee('Reserved Amount')
            ->assertSee('Monthly Inflow vs Outflow Trend')
            ->assertSee($month->format('M'))
            ->assertSee($month->format('M').' inflow: MMK 12,500.00')
            ->assertSee($month->format('M').' outflow: MMK 2,500.00')
            ->assertSee('projects: 1')
            ->assertSee('Role Distribution')
            ->assertSee('System Overview &amp; Pending Applications', false)
            ->assertSee('Recent Registrations')
            ->assertSee('Project Management Quick Actions')
            ->assertSee('MMK 12,500.00')
            ->assertSee('MMK 2,500.00')
            ->assertSee('MMK 1,000.00');
    }
}
