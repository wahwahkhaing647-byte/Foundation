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
use App\Services\ReportExportService;
use Carbon\CarbonImmutable;
use Database\Seeders\FoundationRbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertViewHas('financialDetails', static fn (array $details): bool => (float) $details['monthly_trend']->last()['income'] === 1000.0
                && (float) $details['monthly_trend']->last()['outflow'] === 250.0
                && (float) $details['period_summary']['income'] === 1000.0
                && (float) $details['period_summary']['outflow'] === 250.0
                && (float) $details['period_summary']['net_activity'] === 750.0
                && $details['outflow_by_category']->first()['name'] === 'Education'
                && $details['recent_transactions']->count() === 2
            )
            ->assertSee('Current Fund Snapshot')
            ->assertSee('Selected-Period Activity')
            ->assertSee('Selected-period net activity')
            ->assertSeeInOrder([
                'Total Income',
                'Total Outflow',
                'Fund Balance',
                'Total Approved Assistance',
                'Reserved Amount',
                'Available for Approvals',
            ])
            ->assertSee('Monthly Cash Flow in Selected Period')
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
            ->with(\Mockery::on(static fn (array $data): bool => $data['hasFinancialRecords']
                && (float) $data['summary']['income'] === 1000.0
                && (float) $data['summary']['paid_assistance'] === 250.0
                && (float) $data['summary']['approved_assistance'] === 600.0
                && (float) $data['summary']['fund_balance'] === 750.0
                && (float) $data['summary']['available_balance'] === 400.0
                && (float) $data['financialDetails']['period_summary']['net_activity'] === 750.0
            ))
            ->andReturn(response('%PDF-test'));
        $this->app->instance(ReportExportService::class, $exporter);

        $this->actingAs($admin)
            ->get(route('role.reports.financial.pdf', ['roleSlug' => 'report-admin']))
            ->assertOk();
    }

    public function test_financial_report_filters_activity_by_verification_and_disbursement_dates_only(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-19 12:00:00'));
        $this->addCurrency();
        $admin = $this->reportUser();
        $statuses = $this->financialStatuses();
        $project = $this->project($statuses);
        $donor = User::factory()->create();

        $inPeriodDonation = Donation::query()->create([
            'user_id' => $donor->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '100.00',
            'status_id' => $statuses['received']->getKey(),
            'donated_at' => '2026-12-01 09:00:00',
        ]);
        foreach (['2026-12-06 09:00:00', '2026-12-07 09:00:00'] as $verifiedAt) {
            DonationPayment::query()->create([
                'donation_id' => $inPeriodDonation->getKey(),
                'amount' => '100.00',
                'method' => 'kpay',
                'status_id' => $statuses['received']->getKey(),
                'verified_at' => $verifiedAt,
            ]);
        }

        $outOfPeriodDonation = Donation::query()->create([
            'user_id' => $donor->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '200.00',
            'status_id' => $statuses['received']->getKey(),
            'donated_at' => '2026-12-06 09:00:00',
        ]);
        DonationPayment::query()->create([
            'donation_id' => $outOfPeriodDonation->getKey(),
            'amount' => '200.00',
            'method' => 'wavepay',
            'status_id' => $statuses['received']->getKey(),
            'verified_at' => '2026-12-12 09:00:00',
        ]);

        $this->application($project, $statuses['approved'], '50.00', '2026-12-09 09:00:00');
        $this->application($project, $statuses['approved'], '75.00', '2026-12-12 09:00:00');
        $this->application($project, $statuses['approved'], '50.00');

        $filters = [
            'roleSlug' => 'report-admin',
            'from_date' => '2026-12-05',
            'to_date' => '2026-12-10',
        ];

        $this->actingAs($admin)
            ->get(route('role.reports.financial', $filters))
            ->assertOk()
            ->assertViewHas('summary', static fn (array $summary): bool => (float) $summary['income'] === 300.0
                && (float) $summary['paid_assistance'] === 125.0
                && (float) $summary['approved_assistance'] === 175.0
                && (float) $summary['fund_balance'] === 175.0
                && (float) $summary['awaiting_payment'] === 50.0
                && (float) $summary['available_balance'] === 125.0
            )
            ->assertViewHas('financialDetails', function (array $details): bool {
                $this->assertEquals(100.0, $details['period_summary']['income']);
                $this->assertEquals(50.0, $details['period_summary']['outflow']);
                $this->assertEquals(50.0, $details['period_summary']['net_activity']);
                $this->assertSame(1, $details['monthly_trend']->count());
                $this->assertEquals(100.0, $details['monthly_trend']->first()['income']);
                $this->assertEquals(50.0, $details['monthly_trend']->first()['outflow']);
                $this->assertEquals(50.0, $details['outflow_by_category']->first()['amount']);
                $this->assertSame(2, $details['recent_transactions']->count());

                return true;
            })
            ->assertSee('Current Fund Snapshot')
            ->assertSee('Selected-Period Activity')
            ->assertSee('MMK 300')
            ->assertSee('MMK 125')
            ->assertSee('MMK 100')
            ->assertSee('MMK 50');

        $csv = $this->actingAs($admin)
            ->get(route('role.reports.financial.csv', $filters));
        $csv->assertOk();
        ob_start();
        $csv->baseResponse->sendContent();
        $csvContent = ob_get_clean();
        $this->assertStringContainsString('Selected-Period Activity', $csvContent);
        $this->assertStringContainsString('"Selected-period income",100', $csvContent);
        $this->assertStringContainsString('"Selected-period outflow",50', $csvContent);
        $this->assertStringContainsString('"Selected-period net activity",50', $csvContent);

        $exporter = \Mockery::mock(ReportExportService::class);
        $exporter->shouldReceive('financial')
            ->once()
            ->with(\Mockery::on(static fn (array $data): bool => (float) $data['summary']['fund_balance'] === 175.0
                && (float) $data['financialDetails']['period_summary']['income'] === 100.0
                && (float) $data['financialDetails']['period_summary']['outflow'] === 50.0
                && (float) $data['financialDetails']['period_summary']['net_activity'] === 50.0
            ))
            ->andReturn(response('%PDF-test'));
        $this->app->instance(ReportExportService::class, $exporter);

        $this->actingAs($admin)
            ->get(route('role.reports.financial.pdf', $filters))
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

    public function test_report_permissions_follow_role_matrix_and_protect_financial_report_exports(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $rolePermissions = [
            'super-admin' => [
                'view financial reports',
                'view project reports',
                'view assistance reports',
                'view donation reports',
            ],
            'fund-manager' => [
                'view financial reports',
                'view donation reports',
            ],
            'assistant-admin' => [
                'view project reports',
                'view assistance reports',
            ],
            'user' => [],
        ];

        foreach ($rolePermissions as $roleName => $expectedPermissions) {
            $role = Role::query()->where('name', $roleName)->firstOrFail();

            foreach ([
                'view financial reports',
                'view project reports',
                'view assistance reports',
                'view donation reports',
            ] as $permission) {
                $this->assertSame(
                    in_array($permission, $expectedPermissions, true),
                    $role->hasPermissionTo($permission),
                    "{$roleName} report permission mismatch for {$permission}"
                );
            }
        }

        $this->assertDatabaseMissing('permissions', [
            'name' => 'view reports',
            'guard_name' => 'web',
        ]);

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
        $this->get(route('role.reports.financial.csv', ['roleSlug' => 'super-admin']))
            ->assertOk();

        $fundManager = $this->reportUserWithRole('fund-manager');
        $this->actingAs($fundManager)
            ->get(route('role.reports.financial', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('Financial Report')
            ->assertDontSee('Project Report');
        $this->get(route('role.reports.financial.pdf', ['roleSlug' => 'fund-manager']))
            ->assertOk();
        $this->get(route('role.reports.financial.csv', ['roleSlug' => 'fund-manager']))
            ->assertOk();

        $assistanceAdmin = $this->reportUserWithRole('assistant-admin');
        $this->actingAs($assistanceAdmin)
            ->get(route('role.reports.financial', ['roleSlug' => 'assistant-admin']))
            ->assertForbidden();
        $this->get(route('role.reports.financial.pdf', ['roleSlug' => 'assistant-admin']))
            ->assertForbidden();
        $this->get(route('role.reports.financial.csv', ['roleSlug' => 'assistant-admin']))
            ->assertForbidden();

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

    public function test_report_permission_migration_replaces_only_the_legacy_report_grant(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $newPermissionNames = ['view financial reports', 'view project reports'];
        Permission::query()->whereIn('name', $newPermissionNames)->delete();

        $legacyPermission = Permission::query()->create([
            'name' => 'view reports',
            'guard_name' => 'web',
        ]);

        foreach (['super-admin', 'fund-manager', 'assistant-admin', 'user'] as $roleName) {
            Role::query()->where('name', $roleName)->firstOrFail()
                ->givePermissionTo($legacyPermission);
        }

        $customRole = Role::query()->create([
            'name' => 'custom-report-role',
            'guard_name' => 'web',
        ]);
        $customRole->givePermissionTo(
            $legacyPermission,
            Permission::query()->where('name', 'view funds')->firstOrFail()
        );
        $directPermissionUser = User::factory()->create();
        $directPermissionUser->givePermissionTo($legacyPermission);

        $migration = require database_path(
            'migrations/2026_12_22_100000_split_report_permissions.php'
        );
        $migration->up();

        $this->assertDatabaseMissing('permissions', [
            'name' => 'view reports',
            'guard_name' => 'web',
        ]);
        $this->assertDatabaseHas('permissions', [
            'name' => 'view financial reports',
            'guard_name' => 'web',
        ]);
        $this->assertDatabaseHas('permissions', [
            'name' => 'view project reports',
            'guard_name' => 'web',
        ]);

        $expected = [
            'super-admin' => ['view financial reports', 'view project reports'],
            'fund-manager' => ['view financial reports'],
            'assistant-admin' => ['view project reports'],
            'user' => [],
        ];

        foreach ($expected as $roleName => $permissions) {
            $role = Role::query()->where('name', $roleName)->firstOrFail();

            foreach ($newPermissionNames as $permissionName) {
                $this->assertSame(
                    in_array($permissionName, $permissions, true),
                    $role->hasPermissionTo($permissionName)
                );
            }

        }

        $this->assertTrue($customRole->fresh()->hasPermissionTo('view funds'));
        $this->assertDatabaseMissing('role_has_permissions', [
            'permission_id' => $legacyPermission->getKey(),
        ]);
        $this->assertDatabaseMissing('model_has_permissions', [
            'permission_id' => $legacyPermission->getKey(),
            'model_id' => $directPermissionUser->getKey(),
        ]);
        $this->assertTrue(
            Role::query()->where('name', 'assistant-admin')->firstOrFail()
                ->hasPermissionTo('view assistance reports')
        );
        $this->assertTrue(
            Role::query()->where('name', 'fund-manager')->firstOrFail()
                ->hasPermissionTo('view donation reports')
        );
    }

    private function reportUser(): User
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => 'view financial reports',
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

    private function reportUserWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::query()->where('name', $roleName)->firstOrFail());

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
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $status->getKey(),
            'requested_amount' => $approvedAmount ?? '700.00',
            'approved_amount' => $approvedAmount,
            'contact_phone' => '+1 555 0100',
            'home_address' => '123 Example Street',
            'family_member_count' => 2,
            'reason' => 'Education costs.',
        ]);
        if ($disbursedAt !== null) {
            $application->disbursement()->create(['disbursed_at' => $disbursedAt]);
        }

        return $application;
    }
}
