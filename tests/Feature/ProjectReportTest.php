<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\ProjectFundTotals;
use App\Services\ReportExportService;
use Database\Seeders\FoundationRbacSeeder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_report_uses_canonical_fund_totals_and_aggregates_project_activity(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $statuses = $this->statuses();
        $education = $this->project('Education support', $statuses['active'], 'Education');
        $health = $this->project('Health support', $statuses['completed'], 'Health');
        $other = $this->project('Other support', $statuses['active'], 'Other');
        $this->project('Pending support', $statuses['pending'], 'Pending');
        $donor = User::factory()->create(['email' => 'private-project-donor@example.test']);
        $paidBeneficiary = User::factory()->create();
        $unpaidBeneficiary = User::factory()->create();
        $pendingBeneficiary = User::factory()->create();

        $donation = $this->donation($donor, $education, $statuses['received'], '1000.00');
        $this->payment($donation, $statuses['received'], '1000.00');
        $this->payment($donation, $statuses['received'], '1000.00');
        $this->donationWithPayment($donor, $health, $statuses['received'], '500.00');

        $this->application($paidBeneficiary, $education, $statuses['assistance_approved'], '300.00', now()->toDateTimeString());
        $this->application($pendingBeneficiary, $education, $statuses['assistance_pending']);
        $this->application($unpaidBeneficiary, $health, $statuses['assistance_approved'], '200.00');

        $admin = $this->userWithRole('super-admin');

        $this->actingAs($admin)
            ->get(route('role.reports.projects', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_projects'] === 4
                && $summary['active_projects'] === 2
                && $summary['pending_projects'] === 1
                && $summary['completed_projects'] === 1
                && (float) $summary['donations_received'] === 1500.0
                && $summary['assistance_applications'] === 3
                && (float) $summary['approved_assistance'] === 500.0
            )
            ->assertViewHas('projects', function (LengthAwarePaginator $projects): bool {
                $education = $projects->getCollection()->firstWhere('name', 'Education support');
                $health = $projects->getCollection()->firstWhere('name', 'Health support');
                $other = $projects->getCollection()->firstWhere('name', 'Other support');
                $pending = $projects->getCollection()->firstWhere('name', 'Pending support');

                return (float) $education['donation_received'] === 1000.0
                    && $education['assistance_applications'] === 2
                    && $education['approved_applications'] === 1
                    && (float) $education['approved_assistance'] === 300.0
                    && (float) $health['donation_received'] === 500.0
                    && $health['assistance_applications'] === 1
                    && $health['approved_applications'] === 1
                    && (float) $health['approved_assistance'] === 200.0
                    && $other['assistance_applications'] === 0
                    && $pending['status_key'] === 'pending';
            })
            ->assertSee('Project Fund Income')
            ->assertSee('Donation Allocation &amp; Funding Progress', false)
            ->assertSee('1 Pending')
            ->assertSee('MMK 1,500')
            ->assertSee('MMK 500')
            ->assertDontSee('MMK 1,000.00')
            ->assertDontSee('private-project-donor@example.test')
            ->assertDontSee('PRIVATE-PROJECT-ADDRESS')
            ->assertDontSee('PRIVATE-PROJECT-REVIEW');

        $csvResponse = $this->actingAs($admin)
            ->get(route('role.reports.projects.csv', ['roleSlug' => 'super-admin']));
        $csvResponse->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('"Project Name",Category,Status', $csvResponse->streamedContent());
        $this->assertStringContainsString('Education support', $csvResponse->streamedContent());
    }

    public function test_project_category_and_status_filters_scope_summary_and_table(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $statuses = $this->statuses();
        $this->project('Education support', $statuses['active'], 'Education');
        $health = $this->project('Health support', $statuses['completed'], 'Health');
        $donor = User::factory()->create();
        $beneficiary = User::factory()->create();
        $this->donationWithPayment($donor, $health, $statuses['received'], '500.00');
        $this->application($beneficiary, $health, $statuses['assistance_approved'], '200.00');
        $admin = $this->userWithRole('assistant-admin');

        $this->actingAs($admin)
            ->get(route('role.reports.projects', [
                'roleSlug' => 'assistant-admin',
                'project_id' => $health->getKey(),
                'category_id' => $health->category_id,
                'status_id' => $statuses['completed']->getKey(),
            ]))
            ->assertOk()
            ->assertSee(route('role.reports.projects.pdf', [
                'roleSlug' => 'assistant-admin',
                'project_id' => $health->getKey(),
                'category_id' => $health->category_id,
                'status_id' => $statuses['completed']->getKey(),
            ]))
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_projects'] === 1
                && $summary['active_projects'] === 0
                && $summary['completed_projects'] === 1
                && (float) $summary['donations_received'] === 500.0
                && $summary['assistance_applications'] === 1
                && (float) $summary['approved_assistance'] === 200.0
            )
            ->assertViewHas('projects', fn (LengthAwarePaginator $projects): bool => $projects->count() === 1
                && $projects->getCollection()->first()['name'] === 'Health support'
            );
    }

    public function test_project_report_summary_and_rows_use_the_same_assistance_status_category(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $statuses = $this->statuses();
        $project = $this->project('Education support', $statuses['active'], 'Education');

        $this->application(
            User::factory()->create(),
            $project,
            $statuses['assistance_pending']
        );

        $unrelatedCategory = MasterDataCategory::query()->create([
            'key' => 'unrelated-status',
            'name' => 'Unrelated Status',
            'is_active' => true,
        ]);
        $unrelatedStatus = $this->item($unrelatedCategory, 'unrelated');
        $invalidApplication = $this->application(
            User::factory()->create(),
            $project,
            $statuses['assistance_pending']
        );
        $invalidApplication->update(['status_id' => $unrelatedStatus->getKey()]);
        $admin = $this->userWithRole('super-admin');

        $this->actingAs($admin)
            ->get(route('role.reports.projects', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['assistance_applications'] === 1
            )
            ->assertViewHas('projects', function (LengthAwarePaginator $projects): bool {
                $project = $projects->getCollection()->first();

                return $project['assistance_applications'] === 1
                    && $project['approved_applications'] === 0;
            });
    }

    public function test_project_report_paginates_rows_and_keeps_filtered_summary_totals(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $statuses = $this->statuses();
        $projects = [];

        for ($number = 1; $number <= 12; $number++) {
            $projects[] = $this->project(
                'Pagination project '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                $statuses['active'],
                'Pagination '.$number
            );
        }

        $donor = User::factory()->create();
        $donation = $this->donation($donor, $projects[0], $statuses['received'], '100.00');
        $this->payment($donation, $statuses['received'], '100.00');
        $this->payment($donation, $statuses['received'], '100.00');
        $this->application(
            User::factory()->create(),
            $projects[11],
            $statuses['assistance_approved'],
            '250.00'
        );
        $admin = $this->userWithRole('super-admin');

        $this->actingAs($admin)
            ->get(route('role.reports.projects', [
                'roleSlug' => 'super-admin',
                'status_id' => $statuses['active']->getKey(),
            ]))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_projects'] === 12
                && $summary['active_projects'] === 12
                && $summary['assistance_applications'] === 1
                && (float) $summary['donations_received'] === 100.0
                && (float) $summary['approved_assistance'] === 250.0
            )
            ->assertViewHas('projects', function (LengthAwarePaginator $page): bool {
                $firstProject = $page->getCollection()->first();

                return $page->count() === 10
                    && $page->total() === 12
                    && $firstProject['name'] === 'Pagination project 01'
                    && (float) $firstProject['donation_received'] === 100.0;
            })
            ->assertSee('page=2', false)
            ->assertSee('status_id='.$statuses['active']->getKey(), false);

        $this->actingAs($admin)
            ->get(route('role.reports.projects', [
                'roleSlug' => 'super-admin',
                'status_id' => $statuses['active']->getKey(),
                'page' => 2,
            ]))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_projects'] === 12
                && (float) $summary['approved_assistance'] === 250.0
            )
            ->assertViewHas('projects', fn (LengthAwarePaginator $page): bool => $page->count() === 2
                && $page->getCollection()->last()['name'] === 'Pagination project 12'
                && (float) $page->getCollection()->last()['approved_assistance'] === 250.0
            );

        $exporter = \Mockery::mock(ReportExportService::class);
        $exporter->shouldReceive('projects')
            ->once()
            ->with(\Mockery::on(static function (array $data) use ($statuses): bool {
                $projects = collect($data['projects']);
                $lastProject = $projects->firstWhere('name', 'Pagination project 12');

                return count($data['projects']) === 12
                    && (int) $data['filters']['status_id'] === (int) $statuses['active']->getKey()
                    && $data['summary']['total_projects'] === 12
                    && (float) $data['summary']['approved_assistance'] === 250.0
                    && $lastProject !== null
                    && (float) $lastProject['approved_assistance'] === 250.0;
            }))
            ->andReturn(response('%PDF-test'));
        $this->app->instance(ReportExportService::class, $exporter);

        $this->actingAs($admin)
            ->get(route('role.reports.projects.pdf', [
                'roleSlug' => 'super-admin',
                'status_id' => $statuses['active']->getKey(),
                'page' => 2,
            ]))
            ->assertOk();
    }

    public function test_project_fund_totals_group_queries_count_each_donation_once(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $statuses = $this->statuses();
        $firstProject = $this->project('First grouped project', $statuses['active'], 'Grouped First');
        $secondProject = $this->project('Second grouped project', $statuses['active'], 'Grouped Second');
        $donor = User::factory()->create();
        $firstDonation = $this->donation($donor, $firstProject, $statuses['received'], '100.00');
        $this->payment($firstDonation, $statuses['received'], '100.00');
        $this->payment($firstDonation, $statuses['received'], '100.00');
        $this->donationWithPayment($donor, $secondProject, $statuses['received'], '300.00');
        $this->application(
            User::factory()->create(),
            $firstProject,
            $statuses['assistance_approved'],
            '55.00'
        );

        $connection = DB::connection();
        $connection->flushQueryLog();
        $connection->enableQueryLog();

        try {
            $summaries = app(ProjectFundTotals::class)->financialSummariesByProjectIds([
                $firstProject->getKey(),
                $secondProject->getKey(),
            ]);
            $queryCount = count($connection->getQueryLog());
        } finally {
            $connection->disableQueryLog();
            $connection->flushQueryLog();
        }

        $this->assertSame(4, $queryCount, 'Grouped fund totals use bounded income, snapshot integrity, approved, and paid queries.');
        $this->assertSame('100.00', $summaries[$firstProject->getKey()]['income']);
        $this->assertSame('55.00', $summaries[$firstProject->getKey()]['approved_assistance']);
        $this->assertSame('300.00', $summaries[$secondProject->getKey()]['income']);
        $this->assertSame('0.00', $summaries[$secondProject->getKey()]['approved_assistance']);
    }

    public function test_project_report_displays_an_empty_state_for_no_projects(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $admin = $this->userWithRole('super-admin');

        $this->actingAs($admin)
            ->get(route('role.reports.projects', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Total Projects')
            ->assertSee('MMK 0')
            ->assertSee('No projects match these filters')
            ->assertSee(route('role.reports.projects.pdf', ['roleSlug' => 'super-admin']), false);

        $response = $this->get(route('role.reports.projects.pdf', ['roleSlug' => 'super-admin']));
        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_project_report_is_granted_only_to_super_admin_and_assistance_admin(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();

        foreach (['super-admin', 'assistant-admin'] as $roleName) {
            $user = $this->userWithRole($roleName);
            $response = $this->actingAs($user)
                ->get(route('role.reports.projects', ['roleSlug' => $roleName]))
                ->assertOk()
                ->assertSee('Project Report')
                ->assertSee(route('role.reports.projects', ['roleSlug' => $roleName]), false)
                ->assertSee('bg-emerald-100 font-semibold text-[#123f35]', false);

            if ($roleName === 'assistant-admin') {
                $response->assertDontSee('Financial Report');
            } else {
                $response->assertSee('Financial Report');
            }

            $this->get(route('role.reports.projects.pdf', ['roleSlug' => $roleName]))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
            $this->get(route('role.reports.projects.csv', ['roleSlug' => $roleName]))
                ->assertOk();
        }

        foreach (['fund-manager', 'user'] as $roleName) {
            $this->flushSession();
            $this->actingAs($this->userWithRole($roleName))
                ->get(route('role.reports.projects', ['roleSlug' => $roleName]))
                ->assertForbidden();
            $this->get(route('role.reports.projects.pdf', ['roleSlug' => $roleName]))
                ->assertForbidden();
            $this->get(route('role.reports.projects.csv', ['roleSlug' => $roleName]))
                ->assertForbidden();
        }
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
    private function statuses(): array
    {
        $projectCategory = MasterDataCategory::query()->create([
            'key' => 'project-status',
            'name' => 'Project Status',
            'is_active' => true,
        ]);
        $paymentCategory = MasterDataCategory::query()->create([
            'key' => 'payment-status',
            'name' => 'Payment Status',
            'is_active' => true,
        ]);
        $assistanceCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $statuses = [
            'active' => $this->item($projectCategory, 'active'),
            'pending' => $this->item($projectCategory, 'pending'),
            'completed' => $this->item($projectCategory, 'completed'),
            'received' => $this->item($paymentCategory, 'received'),
            'assistance_pending' => $this->item($assistanceCategory, 'pending'),
            'assistance_approved' => $this->item($assistanceCategory, 'approved'),
        ];

        return $statuses;
    }

    private function item(MasterDataCategory $category, string $key): MasterDataItem
    {
        return MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $category->getKey(), 'key' => $key],
            [
                'value' => str($key)->headline()->toString(),
                'label' => str($key)->headline()->toString(),
                'is_active' => true,
            ]
        );
    }

    private function project(string $name, MasterDataItem $status, string $categoryName): Project
    {
        $categoryStatus = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'category-status'],
            ['name' => 'Category Status', 'is_active' => true]
        );
        $activeCategoryStatus = $this->item($categoryStatus, 'active');
        $owner = User::factory()->create();
        $category = Category::query()->create([
            'name' => $categoryName,
            'description' => $categoryName.' category.',
            'created_by' => $owner->getKey(),
            'status_id' => $activeCategoryStatus->getKey(),
        ]);

        return Project::query()->create([
            'category_id' => $category->getKey(),
            'project_code' => 'PROJECT-REPORT-'.uniqid(),
            'name' => $name,
            'description' => $name.'.',
            'target_fund_amount' => '10000.00',
            'status_id' => $status->getKey(),
            'donation_availability_id' => $status->getKey(),
            'application_availability_id' => $status->getKey(),
            'created_by' => $owner->getKey(),
        ]);
    }

    private function donation(
        User $donor,
        Project $project,
        MasterDataItem $status,
        string $amount
    ): Donation {
        return Donation::query()->forceCreate([
            ...(! Donation::query()->exists() ? ['id' => 2] : []),
            'user_id' => $donor->getKey(),
            'project_id' => $project->getKey(),
            'amount' => $amount,
            'status_id' => $status->getKey(),
            'donated_at' => now(),
        ]);
    }

    private function donationWithPayment(
        User $donor,
        Project $project,
        MasterDataItem $status,
        string $amount
    ): Donation {
        $donation = $this->donation($donor, $project, $status, $amount);
        $this->payment($donation, $status, $amount);

        return $donation;
    }

    private function payment(Donation $donation, MasterDataItem $status, string $amount): DonationPayment
    {
        return DonationPayment::query()->create([
            'donation_id' => $donation->getKey(),
            'amount' => $amount,
            'method' => 'kpay',
            'status_id' => $status->getKey(),
            'verified_at' => now(),
        ]);
    }

    private function application(
        User $beneficiary,
        Project $project,
        MasterDataItem $status,
        ?string $approvedAmount = null,
        ?string $disbursedAt = null
    ): FinancialAssistanceApplication {
        $application = FinancialAssistanceApplication::query()->forceCreate([
            ...(! FinancialAssistanceApplication::query()->exists() ? ['id' => 2] : []),
            'project_id' => $project->getKey(),
            'user_id' => $beneficiary->getKey(),
            'status_id' => $status->getKey(),
            'requested_amount' => $approvedAmount ?? '700.00',
            'approved_amount' => $approvedAmount,
            'contact_phone' => '+1 555 0199',
            'home_address' => 'PRIVATE-PROJECT-ADDRESS',
            'family_member_count' => 2,
            'reason' => 'PRIVATE-PROJECT-REASON',
            'review_note' => 'PRIVATE-PROJECT-REVIEW',
        ]);
        if ($disbursedAt !== null) {
            $application->disbursement()->create(['disbursed_at' => $disbursedAt]);
        }

        return $application;
    }

    private function userWithRole(string $roleName): User
    {
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
