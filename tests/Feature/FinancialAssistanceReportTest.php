<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\ReportExportService;
use Database\Seeders\FoundationRbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialAssistanceReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_counts_current_statuses_and_uses_canonical_approved_and_paid_totals(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $statuses = $this->statuses();
        $education = $this->project('Education support');
        $health = $this->project('Health support');
        $beneficiaryOne = User::factory()->create(['email' => 'private-beneficiary@example.test']);
        $beneficiaryTwo = User::factory()->create();
        $beneficiaryThree = User::factory()->create();
        $admin = $this->userWithRole('assistance-admin');

        $this->application($beneficiaryOne, $education, $statuses['approved'], '1000.00', '2026-04-10 09:00:00', '2026-04-12 11:00:00');
        $this->application($beneficiaryOne, $education, $statuses['approved'], '500.00');
        $this->application($beneficiaryTwo, $health, $statuses['pending']);
        $this->application($beneficiaryThree, $health, $statuses['rejected'], '900.00');

        $this->actingAs($admin)
            ->get(route('role.reports.assistance', ['roleSlug' => 'assistance-admin']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool =>
                $summary['total_applications'] === 4
                && $summary['pending_applications'] === 1
                && $summary['approved_applications'] === 2
                && $summary['rejected_applications'] === 1
                && (float) $summary['approved_amount'] === 1500.0
                && (float) $summary['paid_assistance'] === 1000.0
                && $summary['unique_beneficiaries'] === 3
                && $summary['paid_approved_applications'] === 1
                && $summary['unpaid_approved_applications'] === 1
            )
            ->assertViewHas('statuses', function ($statuses): bool {
                $counts = $statuses->keyBy('key');

                return $counts->get('pending')['application_count'] === 1
                    && $counts->get('approved')['application_count'] === 2
                    && $counts->get('rejected')['application_count'] === 1;
            })
            ->assertViewHas('projects', function ($projects): bool {
                $education = $projects->firstWhere('name', 'Education support');
                $health = $projects->firstWhere('name', 'Health support');

                return $education['application_count'] === 2
                    && $education['beneficiary_count'] === 1
                    && $education['approved_count'] === 2
                    && $education['paid_count'] === 1
                    && $education['pending_count'] === 0
                    && $education['rejected_count'] === 0
                    && (float) $education['approved_amount'] === 1500.0
                    && (float) $education['paid_amount'] === 1000.0
                    && $health['application_count'] === 2
                    && $health['beneficiary_count'] === 2
                    && $health['approved_count'] === 0
                    && $health['pending_count'] === 1
                    && $health['rejected_count'] === 1
                    && (float) $health['approved_amount'] === 0.0
                    && (float) $health['paid_amount'] === 0.0;
            })
            ->assertSee('Financial Assistance Report')
            ->assertSee('Export CSV')
            ->assertSee('Last 30 Days')
            ->assertSee('Year to Date')
            ->assertSee('Applications by Project')
            ->assertSee('Disbursement Progress')
            ->assertSee('MMK 1,500')
            ->assertSee('MMK 1,000')
            ->assertSee('MMK 1,000.00')
            ->assertDontSee('private-beneficiary@example.test')
            ->assertDontSee('+1 555 0199')
            ->assertDontSee('PRIVATE-REVIEW-NOTE');

        $exporter = \Mockery::mock(ReportExportService::class);
        $exporter->shouldReceive('assistance')
            ->once()
            ->with(\Mockery::on(static function (array $data): bool {
                $serializedData = json_encode($data, JSON_THROW_ON_ERROR);

                return $data['summary']['total_applications'] === 4
                    && (float) $data['summary']['approved_amount'] === 1500.0
                    && (float) $data['summary']['paid_assistance'] === 1000.0
                    && ! str_contains($serializedData, 'private-beneficiary@example.test')
                    && ! str_contains($serializedData, '+1 555 0199')
                    && ! str_contains($serializedData, 'PRIVATE-BENEFICIARY-ADDRESS')
                    && ! str_contains($serializedData, 'PRIVATE-APPLICATION-REASON')
                    && ! str_contains($serializedData, 'PRIVATE-REVIEW-NOTE');
            }))
            ->andReturn(response('%PDF-test'));
        $this->app->instance(ReportExportService::class, $exporter);

        $this->actingAs($admin)
            ->get(route('role.reports.assistance.pdf', ['roleSlug' => 'assistance-admin']))
            ->assertOk();

        $this->app->forgetInstance(ReportExportService::class);
        $csvResponse = $this->get(route('role.reports.assistance.csv', [
            'roleSlug' => 'assistance-admin',
        ]))->assertOk();
        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('Financial Assistance Report', $csv);
        $this->assertStringContainsString('Applications by Project', $csv);
        $this->assertStringContainsString('Education support', $csv);
        $this->assertStringContainsString('1000.00', $csv);
    }

    public function test_date_filter_keeps_application_creation_and_disbursement_dates_separate(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $statuses = $this->statuses();
        $project = $this->project();
        $beneficiary = User::factory()->create();
        $admin = $this->userWithRole('super-admin');

        $this->application(
            $beneficiary,
            $project,
            $statuses['approved'],
            '750.00',
            '2026-04-10 09:00:00',
            '2026-04-15 12:00:00',
            '2026-04-15 10:00:00'
        );
        $this->application(
            $beneficiary,
            $project,
            $statuses['rejected'],
            '600.00',
            '2026-01-10 09:00:00',
            null,
            '2026-04-15 11:00:00'
        );

        $this->actingAs($admin)
            ->get(route('role.reports.assistance', [
                'roleSlug' => 'super-admin',
                'from_date' => '2026-04-15',
                'to_date' => '2026-04-15',
            ]))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool =>
                $summary['total_applications'] === 0
                && $summary['approved_applications'] === 0
                && $summary['rejected_applications'] === 0
                && (float) $summary['approved_amount'] === 0.0
                && (float) $summary['paid_assistance'] === 750.0
                && $summary['paid_approved_applications'] === 1
            )
            ->assertViewHas('projects', fn ($projects): bool =>
                $projects->count() === 1
                && $projects->first()['name'] === $project->name
                && $projects->first()['application_count'] === 0
                && $projects->first()['paid_count'] === 1
                && (float) $projects->first()['paid_amount'] === 750.0
                && (float) $projects->sum('paid_amount') === 750.0
            )
            ->assertSee('2026-04-15')
            ->assertSee(route('role.reports.assistance.pdf', [
                'roleSlug' => 'super-admin',
                'from_date' => '2026-04-15',
                'to_date' => '2026-04-15',
            ]));

        $exporter = \Mockery::mock(ReportExportService::class);
        $exporter->shouldReceive('assistance')
            ->once()
            ->with(\Mockery::on(static fn (array $data): bool =>
                $data['filters'] === [
                    'from_date' => '2026-04-15',
                    'to_date' => '2026-04-15',
                ]
                && $data['summary']['total_applications'] === 0
                && (float) $data['summary']['approved_amount'] === 0.0
                && (float) $data['summary']['paid_assistance'] === 750.0
                && count($data['projects']) === 1
                && (float) $data['projects'][0]['paid_amount'] === 750.0
            ))
            ->andReturn(response('%PDF-test'));
        $this->app->instance(ReportExportService::class, $exporter);

        $this->actingAs($admin)
            ->get(route('role.reports.assistance.pdf', [
                'roleSlug' => 'super-admin',
                'from_date' => '2026-04-15',
                'to_date' => '2026-04-15',
            ]))
            ->assertOk();
    }

    public function test_report_shows_empty_state_when_no_applications_match(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $admin = $this->userWithRole('assistance-admin');

        $this->actingAs($admin)
            ->get(route('role.reports.assistance', ['roleSlug' => 'assistance-admin']))
            ->assertOk()
            ->assertSee('Total Applications')
            ->assertSee('MMK 0')
            ->assertSee('No assistance applications in this date range')
            ->assertSee(route('role.reports.assistance.pdf', ['roleSlug' => 'assistance-admin']), false);

        $this->get(route('role.reports.assistance', [
            'roleSlug' => 'assistance-admin',
            'from_date' => '2026-04-15',
        ]))->assertOk();

        $response = $this->get(route('role.reports.assistance.pdf', ['roleSlug' => 'assistance-admin']));
        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_only_super_admin_and_assistance_admin_can_view_the_report(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();

        foreach (['super-admin', 'assistance-admin'] as $roleName) {
            $this->actingAs($this->userWithRole($roleName))
                ->get(route('role.reports.assistance', ['roleSlug' => $roleName]))
                ->assertOk()
                ->assertSee('Financial Assistance Report')
                ->assertSee(route('role.reports.assistance', ['roleSlug' => $roleName]), false)
                ->assertSee('bg-emerald-100 font-semibold text-[#123f35]', false);
            $this->get(route('role.reports.assistance.pdf', ['roleSlug' => $roleName]))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }

        foreach (['fund-manager', 'user'] as $roleName) {
            $this->flushSession();
            $this->actingAs($this->userWithRole($roleName))
                ->get(route('role.reports.assistance', ['roleSlug' => $roleName]))
                ->assertForbidden();
            $this->get(route('role.reports.assistance.pdf', ['roleSlug' => $roleName]))
                ->assertForbidden();
            $this->get(route('role.reports.assistance.csv', ['roleSlug' => $roleName]))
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
        $category = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $statuses = [];

        foreach (['pending', 'approved', 'rejected'] as $key) {
            $statuses[$key] = MasterDataItem::query()->create([
                'master_data_category_id' => $category->getKey(),
                'key' => $key,
                'value' => str($key)->headline()->toString(),
                'label' => str($key)->headline()->toString(),
                'is_active' => true,
            ]);
        }

        return $statuses;
    }

    private function project(string $name = 'Education support'): Project
    {
        $projectStatus = $this->masterItem('project-status', 'active');
        $categoryStatus = $this->masterItem('category-status', 'active');
        $owner = User::factory()->create();
        $category = Category::query()->create([
            'name' => $name.' category',
            'description' => $name.' category.',
            'created_by' => $owner->getKey(),
            'status_id' => $categoryStatus->getKey(),
        ]);

        return Project::query()->create([
            'category_id' => $category->getKey(),
            'project_code' => 'ASSIST-REPORT-'.uniqid(),
            'name' => $name,
            'description' => $name.'.',
            'target_fund_amount' => '10000.00',
            'status_id' => $projectStatus->getKey(),
            'donation_availability_id' => $projectStatus->getKey(),
            'application_availability_id' => $projectStatus->getKey(),
            'created_by' => $owner->getKey(),
        ]);
    }

    private function masterItem(string $categoryKey, string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => $categoryKey],
            ['name' => str($categoryKey)->headline()->toString(), 'is_active' => true]
        );

        return MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $category->getKey(), 'key' => $key],
            [
                'value' => str($key)->headline()->toString(),
                'label' => str($key)->headline()->toString(),
                'is_active' => true,
            ]
        );
    }

    private function application(
        User $beneficiary,
        Project $project,
        MasterDataItem $status,
        ?string $approvedAmount = null,
        string $createdAt = '2026-04-10 09:00:00',
        ?string $disbursedAt = null,
        ?string $reviewedAt = null
    ): FinancialAssistanceApplication {
        $application = FinancialAssistanceApplication::query()->make([
            'project_id' => $project->getKey(),
            'user_id' => $beneficiary->getKey(),
            'status_id' => $status->getKey(),
            'requested_amount' => $approvedAmount ?? '700.00',
            'approved_amount' => $approvedAmount,
            'contact_phone' => '+1 555 0199',
            'home_address' => 'PRIVATE-BENEFICIARY-ADDRESS',
            'family_member_count' => 2,
            'reason' => 'PRIVATE-APPLICATION-REASON',
            'review_note' => 'PRIVATE-REVIEW-NOTE',
            'reviewed_at' => $reviewedAt,
        ]);
        $application->created_at = $createdAt;
        $application->save();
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
