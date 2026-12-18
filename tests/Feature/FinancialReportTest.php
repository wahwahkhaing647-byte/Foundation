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
use Database\Seeders\FoundationRbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\ReportExportService;
use Tests\TestCase;

class FinancialReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_report_uses_canonical_totals_and_formats_whole_mmk_values(): void
    {
        $this->addCurrency();
        $admin = $this->reportUser();
        $statuses = $this->financialStatuses();
        $project = $this->project($statuses);
        $donor = User::factory()->create();
        $donation = Donation::query()->create([
            'user_id' => $donor->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '1000.00',
            'status_id' => $statuses['received']->getKey(),
            'donated_at' => now(),
        ]);

        foreach (['received', 'received'] as $attemptStatus) {
            DonationPayment::query()->create([
                'donation_id' => $donation->getKey(),
                'amount' => '1000.00',
                'method' => 'kpay',
                'status_id' => $statuses[$attemptStatus]->getKey(),
                'verified_at' => now(),
            ]);
        }

        $this->application($project, $statuses['approved'], '250.00', now()->toDateTimeString());
        $this->application($project, $statuses['approved'], '350.00');
        $this->application($project, $statuses['pending'], null);

        $this->actingAs($admin)
            ->get(route('role.reports.financial', ['roleSlug' => 'report-admin']))
            ->assertOk()
            ->assertViewHas('financialDetails', static fn (array $details): bool =>
                (float) $details['monthly_trend']->last()['income'] === 1000.0
                && (float) $details['monthly_trend']->last()['outflow'] === 250.0
                && (float) $details['monthly_trend']->last()['balance'] === 750.0
                && $details['outflow_by_category']->first()['name'] === 'Education'
                && $details['recent_transactions']->count() === 2
            )
            ->assertSeeInOrder([
                'Total Income',
                'Total Outflow',
                'Fund Balance',
                'Total Approved Assistance',
                'Reserved Amount',
                'Available for Approvals',
            ])
            ->assertSee('Monthly Cash Flow &amp; Funds Trend', false)
            ->assertSee('Outflow Breakdown by Project Category')
            ->assertSee('Recent Financial Transactions &amp; Disbursals', false)
            ->assertSee('Date Range:')
            ->assertSee('Export PDF')
            ->assertSee('Export CSV')
            ->assertSee('Back to Dashboard')
            ->assertSee('Education support')
            ->assertSee('MMK 1,000')
            ->assertSee('MMK 250')
            ->assertSee('MMK 750')
            ->assertSee('MMK 600')
            ->assertSee('MMK 350')
            ->assertSee('MMK 400')
            ->assertDontSee('No donation or assistance application records are available yet.')
            ->assertDontSee('MMK 1,000.00');

        $csvResponse = $this->actingAs($admin)
            ->get(route('role.reports.financial.csv', ['roleSlug' => 'report-admin']));
        $csvResponse->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString(
            'attachment;',
            $csvResponse->headers->get('content-disposition')
        );

        $exporter = \Mockery::mock(ReportExportService::class);
        $exporter->shouldReceive('financial')
            ->once()
            ->with(\Mockery::on(static fn (array $data): bool =>
                $data['hasFinancialRecords']
                && (float) $data['summary']['income'] === 1000.0
                && (float) $data['summary']['paid_assistance'] === 250.0
                && (float) $data['summary']['approved_assistance'] === 600.0
                && (float) $data['summary']['fund_balance'] === 750.0
                && (float) $data['summary']['available_balance'] === 400.0
            ))
            ->andReturn(response('%PDF-test'));
        $this->app->instance(ReportExportService::class, $exporter);

        $this->actingAs($admin)
            ->get(route('role.reports.financial.pdf', ['roleSlug' => 'report-admin']))
            ->assertOk();
    }

    public function test_financial_report_displays_zero_totals_when_there_is_no_financial_data(): void
    {
        $this->addCurrency();
        $admin = $this->reportUser();

        $this->actingAs($admin)
            ->get(route('role.reports.financial', ['roleSlug' => 'report-admin']))
            ->assertOk()
            ->assertSee('Total Income')
            ->assertSee('Total Outflow')
            ->assertSee('Fund Balance')
            ->assertSee('Total Approved Assistance')
            ->assertSee('Reserved Amount')
            ->assertSee('Available for Approvals')
            ->assertSee('MMK 0')
            ->assertSee('No donation or assistance application records are available yet.');

        $response = $this->actingAs($admin)
            ->get(route('role.reports.financial.pdf', ['roleSlug' => 'report-admin']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('.pdf', $response->headers->get('content-disposition'));
    }

    public function test_report_permission_is_granted_to_finance_admin_roles_and_required_by_route(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        foreach (['super-admin', 'assistance-admin', 'fund-manager'] as $roleName) {
            $role = Role::query()->where('name', $roleName)->firstOrFail();
            $this->assertTrue($role->hasPermissionTo('view reports'));
        }

        $this->addCurrency();
        $adminRole = Role::query()->where('name', 'super-admin')->firstOrFail();
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->get(route('role.reports.financial', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Reports')
            ->assertSee('Financial Report');
        $this->get(route('role.reports.financial.pdf', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $userRole = Role::query()->where('name', 'user')->firstOrFail();
        $user = User::factory()->create();
        $user->assignRole($userRole);
        $this->flushSession();

        $this->actingAs($user)
            ->get(route('role.reports.financial', ['roleSlug' => 'user']))
            ->assertForbidden();
        $this->get(route('role.reports.financial.pdf', ['roleSlug' => 'user']))
            ->assertForbidden();
        $this->get(route('role.reports.financial.csv', ['roleSlug' => 'user']))
            ->assertForbidden();
    }

    private function reportUser(): User
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => 'view reports',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->firstOrCreate([
            'name' => 'report-admin',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function addCurrency(): void
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'currency'],
            ['name' => 'Currency', 'is_active' => true]
        );

        MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $category->getKey(), 'key' => 'mmk'],
            ['value' => 'MMK', 'label' => 'Myanmar Kyat', 'is_active' => true]
        );
    }

    /**
     * @return array<string, MasterDataItem>
     */
    private function financialStatuses(): array
    {
        $statuses = [];

        foreach ([
            'project-status' => ['active'],
            'category-status' => ['active'],
            'payment-status' => ['received', 'submitted'],
            'financial-assistance-application-status' => ['approved', 'pending'],
        ] as $categoryKey => $statusKeys) {
            $category = MasterDataCategory::query()->create([
                'key' => $categoryKey,
                'name' => str($categoryKey)->headline()->toString(),
                'is_active' => true,
            ]);

            foreach ($statusKeys as $statusKey) {
                $key = match ($categoryKey) {
                    'project-status' => 'project_'.$statusKey,
                    'category-status' => 'category_'.$statusKey,
                    default => $statusKey,
                };
                $statuses[$key] = MasterDataItem::query()->create([
                    'master_data_category_id' => $category->getKey(),
                    'key' => $statusKey,
                    'value' => str($statusKey)->headline()->toString(),
                    'label' => str($statusKey)->headline()->toString(),
                    'is_active' => true,
                ]);
            }
        }

        return $statuses;
    }

    private function project(array $statuses): Project
    {
        $owner = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Education',
            'description' => 'Education assistance.',
            'created_by' => $owner->getKey(),
            'status_id' => $statuses['category_active']->getKey(),
        ]);

        return Project::query()->create([
            'category_id' => $category->getKey(),
            'project_code' => 'REPORT-'.uniqid(),
            'name' => 'Education support',
            'description' => 'A project supporting education.',
            'target_fund_amount' => '1000.00',
            'status_id' => $statuses['project_active']->getKey(),
            'donation_availability_id' => $statuses['project_active']->getKey(),
            'application_availability_id' => $statuses['project_active']->getKey(),
            'created_by' => $owner->getKey(),
        ]);
    }

    private function application(
        Project $project,
        MasterDataItem $status,
        ?string $approvedAmount,
        ?string $disbursedAt = null
    ): FinancialAssistanceApplication {
        return FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $status->getKey(),
            'requested_amount' => $approvedAmount ?? '700.00',
            'approved_amount' => $approvedAmount,
            'contact_phone' => '+1 555 0100',
            'home_address' => '123 Example Street',
            'family_member_count' => 2,
            'reason' => 'Education costs.',
            'disbursed_at' => $disbursedAt,
        ]);
    }
}
