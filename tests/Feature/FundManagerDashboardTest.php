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
use App\Services\DashboardReportService;
use Carbon\CarbonImmutable;
use Database\Seeders\FoundationRbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FundManagerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_fund_overview_trends_use_verified_dates_and_count_each_donation_once(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-19 12:00:00'));

        $paymentStatuses = MasterDataCategory::query()->create([
            'key' => 'payment-status',
            'name' => 'Payment Status',
            'is_active' => true,
        ]);
        $receivedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $paymentStatuses->getKey(),
            'key' => 'received',
            'value' => 'Received',
            'label' => 'Received',
            'is_active' => true,
        ]);
        $category = Category::factory()->create(['name' => 'Emergency Support']);
        $project = Project::factory()->for($category)->withStatus('active')->create();
        $donation = Donation::query()->forceCreate([
            'id' => 2,
            'user_id' => User::factory()->create()->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '100.00',
            'status_id' => $receivedStatus->getKey(),
            'donated_at' => '2026-11-28 09:00:00',
        ]);

        foreach (['2026-12-06 09:00:00', '2026-12-07 09:00:00'] as $verifiedAt) {
            DonationPayment::query()->create([
                'donation_id' => $donation->getKey(),
                'amount' => '100.00',
                'method' => 'cash',
                'status_id' => $receivedStatus->getKey(),
                'verified_at' => $verifiedAt,
            ]);
        }

        $viewFunds = Permission::query()->create([
            'name' => 'view funds',
            'guard_name' => 'web',
        ]);
        $superAdminRole = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $superAdminRole->givePermissionTo($viewFunds);
        $fundManagerRole = Role::query()->create([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $fundManagerRole->givePermissionTo($viewFunds);
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole($superAdminRole);
        $fundManager = User::factory()->create();
        $fundManager->assignRole($fundManagerRole);

        $reports = app(DashboardReportService::class);
        $superAdminTrend = $reports->fundOverviewFor($superAdmin)['financialTrend'];
        $fundManagerTrend = $reports->fundOverviewFor($fundManager)['financialTrend'];

        $this->assertSame(100.0, $superAdminTrend[3]['income']);
        $this->assertSame(0.0, $superAdminTrend[2]['income']);
        $this->assertSame(100.0, $fundManagerTrend[3]['income']);
        $this->assertSame(0.0, $fundManagerTrend[2]['income']);
    }

    public function test_fund_manager_dashboard_keeps_finances_separate_and_fund_overview_respects_project_access(): void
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
        $project = Project::factory()
            ->for(Category::factory())
            ->withStatus('active')
            ->create(['name' => 'Hidden Fund Project']);

        $this->actingAs($manager)
            ->get(route('role.dashboard', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('Fund Overview')
            ->assertDontSee('Verified Donation Income')
            ->assertDontSee('Hidden Fund Project')
            ->assertDontSee('Project Activity &amp; Operations', false);

        $this->get(route('role.fund-overview', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('Project Fund Income')
            ->assertDontSee('Hidden Fund Project')
            ->assertDontSee('Project Fund Summaries')
            ->assertViewHas('fundOverviewProjects', []);
    }

    public function test_fund_manager_project_fund_overview_includes_all_projects_and_reconciles_with_global_totals(): void
    {
        $role = Role::query()->create([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(collect(['view funds', 'view projects'])
            ->map(static fn (string $name): Permission => Permission::query()->create([
                'name' => $name,
                'guard_name' => 'web',
            ])));
        $manager = User::factory()->create();
        $manager->assignRole($role);

        $category = Category::factory()->create();
        $projects = collect(range(1, 5))
            ->map(fn (int $number): Project => Project::factory()
                ->for($category)
                ->withStatus('active')
                ->create(['name' => 'Fund Overview Project '.$number]));

        $paymentStatuses = MasterDataCategory::query()->create([
            'key' => 'payment-status',
            'name' => 'Payment Status',
            'is_active' => true,
        ]);
        $receivedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $paymentStatuses->getKey(),
            'key' => 'received',
            'value' => 'Received',
            'label' => 'Received',
            'is_active' => true,
        ]);
        $verifiedDonation = Donation::query()->forceCreate([
            'id' => 2,
            'user_id' => User::factory()->create()->getKey(),
            'project_id' => $projects[0]->getKey(),
            'amount' => '125.00',
            'status_id' => $receivedStatus->getKey(),
            'donated_at' => now(),
        ]);
        foreach ([now()->subMinute(), now()] as $verifiedAt) {
            DonationPayment::query()->create([
                'donation_id' => $verifiedDonation->getKey(),
                'amount' => '125.00',
                'method' => 'cash',
                'status_id' => $receivedStatus->getKey(),
                'verified_at' => $verifiedAt,
            ]);
        }
        $unverifiedDonation = Donation::query()->create([
            'user_id' => User::factory()->create()->getKey(),
            'project_id' => $projects[1]->getKey(),
            'amount' => '300.00',
            'status_id' => $receivedStatus->getKey(),
            'donated_at' => now(),
        ]);
        DonationPayment::query()->create([
            'donation_id' => $unverifiedDonation->getKey(),
            'amount' => '300.00',
            'method' => 'cash',
            'status_id' => $receivedStatus->getKey(),
            'verified_at' => null,
        ]);

        $applicationStatuses = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $approvedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $applicationStatuses->getKey(),
            'key' => 'approved',
            'value' => 'Approved',
            'label' => 'Approved',
            'is_active' => true,
        ]);
        foreach ([['40.00', now()], ['20.00', null]] as [$approvedAmount, $disbursedAt]) {
            $application = FinancialAssistanceApplication::query()->forceCreate([
                ...(! FinancialAssistanceApplication::query()->exists() ? ['id' => 2] : []),
                'project_id' => $projects[0]->getKey(),
                'user_id' => User::factory()->create()->getKey(),
                'status_id' => $approvedStatus->getKey(),
                'requested_amount' => $approvedAmount,
                'approved_amount' => $approvedAmount,
                'contact_phone' => '+1 555 0100',
                'home_address' => '123 Example Street',
                'family_member_count' => 2,
                'reason' => 'Emergency support.',
            ]);
            if ($disbursedAt !== null) {
                $application->disbursement()->create(['disbursed_at' => $disbursedAt]);
            }
        }

        $this->actingAs($manager)
            ->get(route('role.dashboard', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('Project Activity &amp; Operations', false)
            ->assertSee('Fund Overview Project 5')
            ->assertDontSee('Project Fund income')
            ->assertDontSee('Assistance Disbursed')
            ->assertViewHas('fundManagerDashboard', function (array $dashboard): bool {
                $projects = collect($dashboard['project_initiatives']);
                $this->assertCount(5, $projects);
                $this->assertArrayNotHasKey('donation_amount', $projects->first());

                return true;
            });

        $this->get(route('role.fund-overview', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('Project Fund income')
            ->assertSee('General Support Income')
            ->assertSee('Paid Operating Expenses')
            ->assertSee('General Support Balance')
            ->assertViewHas('financialSummary', function (array $summary): bool {
                $this->assertSame('125.00', $summary['income']);
                $this->assertSame('40.00', $summary['paid_assistance']);
                $this->assertSame('20.00', $summary['awaiting_payment']);
                $this->assertSame('65.00', $summary['available_balance']);

                return true;
            })
            ->assertViewHas('fundOverviewProjects', function (array $projectSummaries): bool {
                $this->assertCount(5, $projectSummaries);
                $this->assertSame(
                    '125.00',
                    number_format((float) collect($projectSummaries)->sum('donation_amount'), 2, '.', '')
                );
                $this->assertSame(
                    '40.00',
                    number_format((float) collect($projectSummaries)->sum('paid_assistance'), 2, '.', '')
                );
                $this->assertSame(
                    '20.00',
                    number_format((float) collect($projectSummaries)->sum('reserved_assistance'), 2, '.', '')
                );
                $this->assertSame(
                    '65.00',
                    number_format((float) collect($projectSummaries)->sum('available_balance'), 2, '.', '')
                );
                $this->assertSame(
                    '0.00',
                    collect($projectSummaries)->firstWhere('name', 'Fund Overview Project 5')['donation_amount']
                );

                return true;
            });
    }

    public function test_fund_overview_and_project_activity_ignore_received_payments_without_verification_timestamps(): void
    {
        $paymentStatuses = MasterDataCategory::query()->create([
            'key' => 'payment-status',
            'name' => 'Payment Status',
            'is_active' => true,
        ]);
        $receivedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $paymentStatuses->getKey(),
            'key' => 'received',
            'value' => 'Received',
            'label' => 'Received',
            'is_active' => true,
        ]);
        $role = Role::query()->create([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(collect(['view funds', 'view payments', 'view projects'])
            ->map(static fn (string $name): Permission => Permission::query()->create([
                'name' => $name,
                'guard_name' => 'web',
            ])));
        $manager = User::factory()->create();
        $manager->assignRole($role);
        $category = Category::factory()->create();
        $project = Project::factory()->for($category)->withStatus('active')->create();

        $unverifiedDonation = Donation::query()->create([
            'user_id' => User::factory()->create()->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '100.00',
            'status_id' => $receivedStatus->getKey(),
            'donated_at' => now(),
        ]);
        DonationPayment::query()->create([
            'donation_id' => $unverifiedDonation->getKey(),
            'amount' => '100.00',
            'method' => 'cash',
            'status_id' => $receivedStatus->getKey(),
            'verified_at' => null,
        ]);

        $verifiedDonation = Donation::query()->create([
            'user_id' => User::factory()->create()->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '200.00',
            'status_id' => $receivedStatus->getKey(),
            'donated_at' => now(),
        ]);
        foreach ([null, now()] as $verifiedAt) {
            DonationPayment::query()->create([
                'donation_id' => $verifiedDonation->getKey(),
                'amount' => '200.00',
                'method' => 'cash',
                'status_id' => $receivedStatus->getKey(),
                'verified_at' => $verifiedAt,
            ]);
        }

        $this->actingAs($manager)
            ->get(route('role.dashboard', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertViewHas('fundManagerDashboard', function (array $dashboard): bool {
                $project = collect($dashboard['project_initiatives'])->first();

                return $project['donation_count'] === 1;
            });

        $this->get(route('role.fund-overview', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertViewHas('financialSummary', function (array $summary): bool {
                $this->assertSame('200.00', $summary['income']);

                return true;
            })
            ->assertViewHas('fundOverviewProjects', function (array $projects): bool {
                $this->assertSame('200.00', $projects[0]['donation_amount']);

                return true;
            });
    }

    public function test_sidebar_shows_assistance_applications_for_view_permission_without_granting_review(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::query()->where('name', 'super-admin')->firstOrFail());
        $fundManager = User::factory()->create();
        $fundManager->assignRole(Role::query()->where('name', 'fund-manager')->firstOrFail());
        $assistanceAdmin = User::factory()->create();
        $assistanceAdmin->assignRole(Role::query()->where('name', 'assistant-admin')->firstOrFail());
        $this->actingAs($assistanceAdmin)
            ->get(route('role.fund-overview', ['roleSlug' => 'assistant-admin']))
            ->assertForbidden();
        $regularUser = User::factory()->create();
        $regularUser->assignRole(Role::query()->where('name', 'user')->firstOrFail());
        $this->actingAs($regularUser)
            ->get(route('role.fund-overview', ['roleSlug' => 'user']))
            ->assertForbidden();

        $extractSidebar = static function (string $html): string {
            $idPosition = strpos($html, 'id="workspace-sidebar"');

            if ($idPosition === false) {
                return '';
            }

            $start = strrpos(substr($html, 0, $idPosition), '<aside');

            if ($start === false) {
                return '';
            }

            $end = strpos($html, '</aside>', $start);

            return $end === false ? '' : substr($html, $start, $end - $start + strlen('</aside>'));
        };
        $extractMenu = static function (string $sidebar, string $menuId): string {
            $start = strpos($sidebar, 'id="'.$menuId.'"');

            if ($start === false) {
                return '';
            }

            $end = strpos($sidebar, '</div>', $start);

            return $end === false ? '' : substr($sidebar, $start, $end - $start);
        };
        $assertDonationsUnderAssistance = function (string $sidebar, string $roleSlug): void {
            $assistanceApplicationsPosition = strpos($sidebar, 'title="Assistance Applications"');
            $donationsPosition = strpos(
                $sidebar,
                'href="'.route('role.donations.index', ['roleSlug' => $roleSlug]).'"'
            );
            $reportsPosition = strpos($sidebar, 'id="reports-menu"');

            $this->assertTrue(
                $assistanceApplicationsPosition !== false
                && $donationsPosition !== false
                && $reportsPosition !== false
                && $assistanceApplicationsPosition < $donationsPosition
                && $donationsPosition < $reportsPosition
            );
        };
        $superAdminResponse = $this->actingAs($superAdmin)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk();
        $this->assertStringContainsString('workspace-header-separator', $superAdminResponse->getContent());
        $superAdminSidebar = $extractSidebar($superAdminResponse->getContent());
        $this->assertNotSame('', $superAdminSidebar);
        $this->assertStringContainsString('sidebar-header-separator', $superAdminSidebar);
        $this->assertStringContainsString(
            'src="'.asset('logo.png').'?v=2" alt="HopeBridge"',
            $superAdminSidebar
        );
        $this->assertStringContainsString('object-contain', $superAdminSidebar);
        foreach ([
            'General Support Fund',
            'Income',
            'Fund Overview',
            'Expenses',
            'Donations',
            'Payment Verification',
            'Disbursements',
            'Financial Reports',
            'Assistance Applications',
        ] as $label) {
            $this->assertStringContainsString($label, $superAdminSidebar);
        }
        $this->assertSame(1, substr_count($superAdminSidebar, 'id="fund-management-menu"'));
        foreach ([
            route('role.fund-overview', ['roleSlug' => 'super-admin']),
            route('role.donations.index', ['roleSlug' => 'super-admin']),
            route('role.financial-assistance-applications.disbursements.index', ['roleSlug' => 'super-admin']),
            route('role.reports.financial', ['roleSlug' => 'super-admin']),
            route('role.financial-assistance-applications.review', ['roleSlug' => 'super-admin']),
        ] as $href) {
            $this->assertSame(1, substr_count($superAdminSidebar, 'href="'.$href.'"'));
        }
        $superAdminFundMenu = $extractMenu($superAdminSidebar, 'fund-management-menu');
        $superAdminReportsMenu = $extractMenu($superAdminSidebar, 'reports-menu');
        $this->assertStringContainsString('Income', $superAdminFundMenu);
        $this->assertStringContainsString('Expenses', $superAdminFundMenu);
        $this->assertSame(3, substr_count($superAdminFundMenu, '<a href='));
        $this->assertStringNotContainsString('Payment Verification', $superAdminFundMenu);
        $this->assertStringNotContainsString(
            'href="'.route('role.donations.index', ['roleSlug' => 'super-admin']).'"',
            $superAdminFundMenu
        );
        $this->assertStringNotContainsString(
            'href="'.route('role.reports.financial', ['roleSlug' => 'super-admin']).'"',
            $superAdminFundMenu
        );
        $this->assertStringNotContainsString(
            'href="'.route('role.donations.index', ['roleSlug' => 'super-admin']).'"',
            $superAdminReportsMenu
        );
        $assertDonationsUnderAssistance($superAdminSidebar, 'super-admin');
        $this->assertStringContainsString(
            'href="'.route('role.reports.financial', ['roleSlug' => 'super-admin']).'"',
            $superAdminReportsMenu
        );

        $fundManagerResponse = $this->actingAs($fundManager)
            ->get(route('role.dashboard', ['roleSlug' => 'fund-manager']))
            ->assertOk();
        $fundManagerSidebar = $extractSidebar($fundManagerResponse->getContent());
        $this->assertNotSame('', $fundManagerSidebar);
        foreach ([
            'General Support Fund',
            'Income',
            'Fund Overview',
            'Expenses',
            'Donations',
            'Payment Verification',
            'Disbursements',
            'Financial Reports',
        ] as $label) {
            $this->assertStringContainsString($label, $fundManagerSidebar);
        }
        $this->assertStringContainsString('Assistance Applications', $fundManagerSidebar);
        foreach ([
            route('role.fund-overview', ['roleSlug' => 'fund-manager']),
            route('role.donations.index', ['roleSlug' => 'fund-manager']),
            route('role.financial-assistance-applications.disbursements.index', ['roleSlug' => 'fund-manager']),
            route('role.reports.financial', ['roleSlug' => 'fund-manager']),
            route('role.financial-assistance-applications.review', ['roleSlug' => 'fund-manager']),
        ] as $href) {
            $this->assertSame(1, substr_count($fundManagerSidebar, 'href="'.$href.'"'));
        }
        $fundManagerFundMenu = $extractMenu($fundManagerSidebar, 'fund-management-menu');
        $fundManagerReportsMenu = $extractMenu($fundManagerSidebar, 'reports-menu');
        $this->assertSame(3, substr_count($fundManagerFundMenu, '<a href='));
        $this->assertStringNotContainsString(
            'href="'.route('role.donations.index', ['roleSlug' => 'fund-manager']).'"',
            $fundManagerFundMenu
        );
        $this->assertStringNotContainsString(
            'href="'.route('role.reports.financial', ['roleSlug' => 'fund-manager']).'"',
            $fundManagerFundMenu
        );
        $this->assertStringNotContainsString(
            'href="'.route('role.donations.index', ['roleSlug' => 'fund-manager']).'"',
            $fundManagerReportsMenu
        );
        $assertDonationsUnderAssistance($fundManagerSidebar, 'fund-manager');
        $this->assertStringContainsString(
            'href="'.route('role.reports.financial', ['roleSlug' => 'fund-manager']).'"',
            $fundManagerReportsMenu
        );
        $this->get(route('role.financial-assistance-applications.review', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertDontSee('Export CSV');
        $this->assertFalse($fundManager->can('review assistance applications'));

        $assistanceAdminResponse = $this->actingAs($assistanceAdmin)
            ->get(route('role.dashboard', ['roleSlug' => 'assistant-admin']))
            ->assertOk();
        $assistanceAdminSidebar = $extractSidebar($assistanceAdminResponse->getContent());
        $this->assertNotSame('', $assistanceAdminSidebar);
        $this->assertStringContainsString('Assistance Applications', $assistanceAdminSidebar);
        $this->assertStringNotContainsString('General Support Fund', $assistanceAdminSidebar);
        $this->assertStringContainsString('Donations', $assistanceAdminSidebar);
        $this->assertStringNotContainsString('Payment Verification', $assistanceAdminSidebar);
        $this->assertStringNotContainsString('Disbursements', $assistanceAdminSidebar);
        $this->assertTrue($assistanceAdmin->can('view donations'));
        $this->assertFalse($assistanceAdmin->can('view payments'));
        $assistanceAdminReportsMenu = $extractMenu($assistanceAdminSidebar, 'reports-menu');
        $this->assertStringNotContainsString(
            'href="'.route('role.donations.index', ['roleSlug' => 'assistant-admin']).'"',
            $assistanceAdminReportsMenu
        );
        $assertDonationsUnderAssistance($assistanceAdminSidebar, 'assistant-admin');
        $this->assertSame(1, substr_count(
            $assistanceAdminSidebar,
            'href="'.route('role.financial-assistance-applications.review', [
                'roleSlug' => 'assistant-admin',
            ]).'"'
        ));
        $this->assertTrue($assistanceAdmin->can('review assistance applications'));
        $this->assertFalse($assistanceAdmin->can('manage disbursements'));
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
            'verified_at' => now(),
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
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $activeProject->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $approvedStatus->getKey(),
            'requested_amount' => '200.00',
            'approved_amount' => '200.00',
            'contact_phone' => '+1 555 0101',
            'home_address' => '456 Example Street',
            'family_member_count' => 3,
            'reason' => 'School supplies.',
        ]);
        $application->disbursement()->create(['disbursed_at' => now()]);

        $this->actingAs($manager)
            ->get(route('role.dashboard', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('Quick Overview')
            ->assertSee('Fund Overview')
            ->assertDontSee('Total Received')
            ->assertDontSee('Reserved Funds')
            ->assertDontSee('Available Balance')
            ->assertDontSee('Verified donation income')
            ->assertSee('Project Status &amp; Activity', false)
            ->assertSee('System Activity &amp; Quick Stats', false)
            ->assertSee('Pending Approvals')
            ->assertSee('Project Activity &amp; Operations', false)
            ->assertDontSee('MMK 1,500')
            ->assertDontSee('MMK 200')
            ->assertSee('Emergency Home Repair Grants')
            ->assertSee('donation')
            ->assertSee('application')
            ->assertDontSee('System Overview')
            ->assertDontSee('Super Admin Control Center')
            ->assertDontSee('Pending Admin Applications');
    }
}
