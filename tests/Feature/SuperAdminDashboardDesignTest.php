<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\DashboardReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;

class SuperAdminDashboardDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_uses_shared_dashboard_without_fund_manager_sections(): void
    {
        $role = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $permissions = collect([
            'manage users',
            'manage roles',
            'manage permissions',
            'manage system permissions',
            'view funds',
        ])->map(static fn (string $name): Permission => Permission::query()->create([
            'name' => $name,
            'guard_name' => 'web',
        ]));
        $role->givePermissionTo($permissions);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        $this->actingAs($admin)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('Super Admin Control Center')
            ->assertSee('Staff Accounts by Role')
            ->assertSee(route('role.fund-overview', ['roleSlug' => 'super-admin']), false)
            ->assertDontSee('Verified Donation Income')
            ->assertDontSee('Quick Overview')
            ->assertDontSee('Project Management &amp; Live Initiatives', false)
            ->assertDontSee('System Activity &amp; Quick Stats');
    }

    public function test_fund_overview_requires_view_funds_at_route_and_service_levels(): void
    {
        $role = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(Permission::query()->create([
            'name' => 'manage roles',
            'guard_name' => 'web',
        ]));
        $admin = User::factory()->create();
        $admin->assignRole($role);

        $this->actingAs($admin)
            ->get(route('role.fund-overview', ['roleSlug' => 'super-admin']))
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(DashboardReportService::class)->fundOverviewFor($admin);
    }

    public function test_super_admin_dashboard_shows_system_activity_and_fund_overview_shows_financial_position(): void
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
            'view reports',
            'view contact messages',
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
            'verified_at' => $month,
        ]);

        $contactStatusCategory = MasterDataCategory::query()->create([
            'key' => 'contact-message-status',
            'name' => 'Contact Message Status',
            'is_active' => true,
        ]);
        $newContactStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $contactStatusCategory->getKey(),
            'key' => 'new',
            'value' => 'New',
            'label' => 'New',
            'is_active' => true,
        ]);
        ContactMessage::query()->create([
            'visitor_name' => 'Visitor',
            'visitor_email' => 'visitor@example.test',
            'status_id' => $newContactStatus->getKey(),
            'message' => 'Please contact our organization.',
        ]);
        ActivityLog::query()->create([
            'user_id' => $admin->getKey(),
            'action' => 'Role Updated',
            'module' => 'Role Management',
            'description' => 'A role was updated.',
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

        $response = $this->actingAs($admin)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('Project Management')
            ->assertSee('Fund Management')
            ->assertSee('Assistance Applications')
            ->assertSee('User &amp; Role Management', false)
            ->assertSee('Communications')
            ->assertSee('Contact Messages')
            ->assertSee(route('role.contact-messages.index', ['roleSlug' => 'super-admin']), false)
            ->assertDontSee('aria-label="Notifications"', false)
            ->assertSee('System Monitoring')
            ->assertSee('Logout')
            ->assertSee('x-show="!sidebarCollapsed"', false)
            ->assertSee('x-show="open && !sidebarCollapsed"', false)
            ->assertSee('Super Admin Control Center')
            ->assertSee('Add New User')
            ->assertSee('System Logs')
            ->assertSee('Export Report')
            ->assertSee('Total Users')
            ->assertSee('Admin Accounts')
            ->assertSee('Active Projects')
            ->assertSee('Pending Applications')
            ->assertSee('Messages Awaiting Review')
            ->assertSee('Staff Accounts by Role')
            ->assertSee('Recent Administrative Activity')
            ->assertSee('Role Updated')
            ->assertDontSee('Verified Donation Income')
            ->assertDontSee('Monthly Inflow vs Outflow Trend')
            ->assertSee('System Overview &amp; Pending Applications', false)
            ->assertSee('Recent Registrations')
            ->assertSee('Project Management Quick Actions')
            ->assertDontSee('Quick Overview')
            ->assertDontSee('Project Management &amp; Live Initiatives', false)
            ->assertViewHas('contactMessagesAwaitingReview', 1);

        $this->get(route('role.fund-overview', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Fund Overview')
            ->assertSee('Verified Donation Income')
            ->assertSee('Assistance Disbursed')
            ->assertSee('Fund Balance')
            ->assertSee('Reserved for Approved Assistance')
            ->assertSee('Available for New Approvals')
            ->assertSee('Income and Disbursement Trends')
            ->assertSee($month->format('M').' verified income: MMK 12,500.00')
            ->assertSee($month->format('M').' assistance disbursed: MMK 2,500.00')
            ->assertSee('Project Fund Summaries')
            ->assertSee('Community Recovery')
            ->assertViewHas('financialSummary', function (array $summary): bool {
                $this->assertSame('12500.00', $summary['income']);
                $this->assertSame('2500.00', $summary['paid_assistance']);
                $this->assertSame('1000.00', $summary['awaiting_payment']);
                $this->assertSame('10000.00', $summary['fund_balance']);
                $this->assertSame('9000.00', $summary['available_balance']);

                return true;
            })
            ->assertViewHas('financialTrend', function (array $trend): bool {
                $this->assertSame(12500.0, collect($trend)->sum('income'));
                $this->assertSame(2500.0, collect($trend)->sum('outflow'));

                return true;
            });

        $html = $response->getContent();
        $projectMenuPosition = strpos($html, 'id="project-management-menu"');
        $this->assertNotFalse($projectMenuPosition);

        $categoryLinkPosition = strpos($html, 'title="Categories"', $projectMenuPosition);
        $projectLinkPosition = strpos($html, 'title="Projects"', $projectMenuPosition);
        $assistanceMenuPosition = strpos($html, 'id="assistance-donations-menu"');
        $this->assertNotFalse($assistanceMenuPosition);

        $assistanceLinkPosition = strpos($html, 'title="Financial Assistance"', $assistanceMenuPosition);
        $reportsPosition = strpos($html, 'aria-controls="reports-menu"');
        $activityHistoryPosition = strpos($html, 'title="Activity History"');

        $this->assertNotFalse($categoryLinkPosition);
        $this->assertNotFalse($projectLinkPosition);
        $this->assertNotFalse($assistanceLinkPosition);
        $this->assertNotFalse($reportsPosition);
        $this->assertNotFalse($activityHistoryPosition);
        $this->assertLessThan($activityHistoryPosition, $reportsPosition);
    }
}
