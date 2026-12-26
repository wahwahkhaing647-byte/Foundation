<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\DonationReview;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Repositories\DonationRepository;
use App\Services\ReportExportService;
use Database\Seeders\FoundationRbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_donation_report_counts_records_and_payment_attempts_separately(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $statuses = $this->statuses();
        $education = $this->project('Education support');
        $health = $this->project('Health support');
        $donor = User::factory()->create(['email' => 'private-donor@example.test']);
        $admin = $this->userWithRole('super-admin');

        $excludedDonation = Donation::query()->forceCreate([
            'id' => 1,
            'user_id' => $donor->getKey(),
            'project_id' => $health->getKey(),
            'amount' => '700.00',
            'status_id' => $statuses['rejected']->getKey(),
            'donated_at' => '2026-04-10 09:00:00',
        ]);
        $this->payment($excludedDonation, $statuses['submitted'], '700.00', 'cash');
        $this->payment(
            $excludedDonation,
            $statuses['received'],
            '700.00',
            'cash',
            '2026-04-10 09:30:00',
            '2026-04-10 09:30:00'
        );
        $this->rejectedPayment($excludedDonation, $statuses['rejected'], '700.00', 'cash');

        $verifiedDonation = $this->donation($donor, $education, $statuses['received'], '1000.00');
        $verifiedPayment = $this->payment(
            $verifiedDonation,
            $statuses['received'],
            '1000.00',
            'kpay',
            '2026-04-10 10:00:00',
            '2026-04-10 10:00:00',
            'PRIVATE-VERIFIED-REFERENCE'
        );
        $this->rejectedPayment($verifiedDonation, $statuses['rejected'], '1000.00', 'wavepay');

        $pendingDonation = $this->donation($donor, $education, $statuses['pending'], '300.00');
        $this->payment($pendingDonation, $statuses['submitted'], '300.00', 'bank_transfer');
        $this->payment($pendingDonation, $statuses['awaiting_collection'], '300.00', 'cash');

        $rejectedDonation = $this->donation($donor, $health, $statuses['rejected'], '500.00');
        $this->rejectedPayment($rejectedDonation, $statuses['rejected'], '500.00', 'cash');

        $operationalSummary = app(DonationRepository::class)->indexSummary();
        $this->assertSame(4, $operationalSummary['total_donations']);
        $this->assertSame(600.0, $operationalSummary['average_donation']);

        $this->actingAs($admin)
            ->get(route('role.reports.donations', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_donations'] === 4
                && (float) $summary['total_donation_amount'] === 1800.0
                && $summary['verified_donations'] === 1
                && (float) $summary['verified_donation_amount'] === 1000.0
                && $summary['pending_payments'] === 3
                && (float) $summary['pending_payment_amount'] === 600.0
                && $summary['rejected_payments'] === 3
                && (float) $summary['rejected_payment_amount'] === 1500.0
            )
            ->assertViewHas('paymentMethods', function ($methods): bool {
                $kpay = $methods->firstWhere('method', 'kpay');
                $wavepay = $methods->firstWhere('method', 'wavepay');

                return $kpay['donation_count'] === 1
                    && (float) $kpay['verified_amount'] === 1000.0
                    && $wavepay['donation_count'] === 0
                    && (float) $wavepay['verified_amount'] === 0.0;
            })
            ->assertViewHas('projects', function ($projects): bool {
                $education = $projects->firstWhere('name', 'Education support');
                $health = $projects->firstWhere('name', 'Health support');

                return $education->donation_count === 2
                    && (float) $education->donation_amount === 1300.0
                    && $education->verified_count === 1
                    && (float) $education->verified_amount === 1000.0
                    && $health->donation_count === 2
                    && (float) $health->donation_amount === 500.0
                    && $health->verified_count === 0;
            })
            ->assertSee('Total Donations')
            ->assertSee('New Export')
            ->assertSee('Export PDF')
            ->assertSee('background-color: #168363; color: #fff;', false)
            ->assertSee('Pending Payments')
            ->assertSee('MMK 1,000')
            ->assertDontSee('MMK 1,000.00')
            ->assertDontSee('private-donor@example.test')
            ->assertDontSee('PRIVATE-VERIFIED-REFERENCE');
    }

    public function test_received_payments_without_verification_timestamps_are_excluded_from_verified_report_totals(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $statuses = $this->statuses();
        $project = $this->project();
        $donor = User::factory()->create();
        $admin = $this->userWithRole('super-admin');

        $donation = $this->donation($donor, $project, $statuses['received'], '800.00');
        $this->payment($donation, $statuses['received'], '800.00', 'kpay', verifiedAt: null);
        $this->payment(
            $donation,
            $statuses['received'],
            '800.00',
            'cash',
            verifiedAt: '2026-04-10 10:00:00'
        );
        $unverifiedDonation = $this->donation($donor, $project, $statuses['received'], '500.00');
        $this->payment($unverifiedDonation, $statuses['received'], '500.00', 'kpay', verifiedAt: null);

        $this->actingAs($admin)
            ->get(route('role.reports.donations', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['verified_donations'] === 1
                && (float) $summary['verified_donation_amount'] === 800.0
            )
            ->assertViewHas('paymentMethods', function ($methods): bool {
                $kpay = $methods->firstWhere('method', 'kpay');
                $cash = $methods->firstWhere('method', 'cash');

                return $kpay['donation_count'] === 0
                    && (float) $kpay['verified_amount'] === 0.0
                    && $cash['donation_count'] === 1
                    && (float) $cash['verified_amount'] === 800.0;
            })
            ->assertViewHas('projects', function ($projects): bool {
                $project = $projects->first();

                return $projects->count() === 1
                    && $project->verified_count === 1
                    && (float) $project->verified_amount === 800.0;
            });
    }

    public function test_donation_index_filters_records_and_exports_formula_safe_csv(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $statuses = $this->statuses();
        $project = $this->project();
        $donor = User::factory()->create([
            'first_name' => '=Formula',
            'last_name' => 'Applicant',
        ]);
        $admin = $this->userWithRole('super-admin');

        $receivedDonation = $this->donation($donor, $project, $statuses['received'], '1000.00');
        $this->payment(
            $receivedDonation,
            $statuses['received'],
            '1000.00',
            'kpay',
            '2026-04-10 10:00:00',
            '2026-04-10 10:00:00',
            'RECEIVED-REFERENCE'
        );

        $pendingDonation = $this->donation($donor, $project, $statuses['pending'], '300.00');
        $this->payment($pendingDonation, $statuses['submitted'], '300.00', 'wavepay');

        $failedDonation = $this->donation($donor, $project, $statuses['rejected'], '500.00');
        $this->rejectedPayment($failedDonation, $statuses['rejected'], '500.00', 'cash');

        $this->actingAs($admin)
            ->get(route('role.donations.index', [
                'roleSlug' => 'super-admin',
                'search' => 'Formula Applicant',
                'method' => 'kpay',
                'status' => 'received',
            ]))
            ->assertOk()
            ->assertSee('Donation Records')
            ->assertSee('Total Funds Received')
            ->assertSee('Average Donation')
            ->assertSee('Pending Verification')
            ->assertSee('Export Data')
            ->assertDontSee('Record Donation')
            ->assertSee('=Formula Applicant')
            ->assertViewHas('donations', fn ($donations): bool => $donations->total() === 1
                && $donations->first()->is($receivedDonation)
            )
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_donations'] === 3
                && $summary['received_donations'] === 1
                && $summary['pending_donations'] === 2
                && $summary['failed_donations'] === 1
                && $summary['funds_received'] === 1000.0
                && $summary['average_donation'] === 600.0
            );

        $export = $this->get(route('role.donations.export', [
            'roleSlug' => 'super-admin',
            'search' => 'Formula Applicant',
            'method' => 'kpay',
            'status' => 'received',
        ]))->assertOk();

        $csv = $export->streamedContent();
        $this->assertStringContainsString('Donation Code', $csv);
        $this->assertStringContainsString('Donor', $csv);
        $this->assertStringContainsString("'=Formula Applicant", $csv);
        $this->assertStringContainsString('RECEIVED-REFERENCE', $csv);
        $this->assertStringNotContainsString('wavepay', $csv);
    }

    public function test_fund_manager_with_view_payments_can_view_global_donations_and_payment_details(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $statuses = $this->statuses();
        $project = $this->project();
        $donor = User::factory()->create([
            'first_name' => 'Global',
            'last_name' => 'Donor',
        ]);
        $fundManager = $this->userWithRole('fund-manager');
        $donation = $this->donation($donor, $project, $statuses['received'], '500.00');
        $this->payment(
            $donation,
            $statuses['received'],
            '500.00',
            'kpay',
            '2026-04-10 10:00:00',
            '2026-04-10 10:00:00',
            'FUND-MANAGER-PAYMENT-REFERENCE'
        );

        $this->actingAs($fundManager)
            ->get(route('role.donations.index', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('Global Donor');

        $this->get(route('role.donations.show', [
            'roleSlug' => 'fund-manager',
            'id' => $donation->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Global Donor')
            ->assertSee('FUND-MANAGER-PAYMENT-REFERENCE');

        $this->get(route('donations.mine'))->assertForbidden();
    }

    public function test_donation_report_applies_dates_to_the_relevant_event_timestamps(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $statuses = $this->statuses();
        $project = $this->project();
        $donor = User::factory()->create();
        $admin = $this->userWithRole('super-admin');

        $verifiedDonation = $this->donation(
            $donor,
            $project,
            $statuses['received'],
            '900.00',
            '2026-01-01 09:00:00'
        );
        $this->payment(
            $verifiedDonation,
            $statuses['received'],
            '900.00',
            'kpay',
            '2026-01-01 09:00:00',
            '2026-04-15 12:00:00'
        );

        $donatedInRange = $this->donation(
            $donor,
            $project,
            $statuses['pending'],
            '200.00',
            '2026-04-15 08:00:00'
        );
        $this->payment(
            $donatedInRange,
            $statuses['submitted'],
            '200.00',
            'bank_transfer',
            '2026-04-15 08:00:00'
        );

        $rejectedDonation = $this->donation(
            $donor,
            $project,
            $statuses['rejected'],
            '400.00',
            '2026-02-01 09:00:00'
        );
        $this->rejectedPayment(
            $rejectedDonation,
            $statuses['rejected'],
            '400.00',
            'cash',
            '2026-04-15 14:00:00'
        );

        $this->actingAs($admin)
            ->get(route('role.reports.donations', [
                'roleSlug' => 'super-admin',
                'from_date' => '2026-04-15',
                'to_date' => '2026-04-15',
            ]))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_donations'] === 1
                && (float) $summary['total_donation_amount'] === 200.0
                && $summary['verified_donations'] === 1
                && (float) $summary['verified_donation_amount'] === 900.0
                && $summary['pending_payments'] === 1
                && (float) $summary['pending_payment_amount'] === 200.0
                && $summary['rejected_payments'] === 1
                && (float) $summary['rejected_payment_amount'] === 400.0
            )
            ->assertSee('2026-04-15')
            ->assertSee(route('role.reports.donations.pdf', [
                'roleSlug' => 'super-admin',
                'from_date' => '2026-04-15',
                'to_date' => '2026-04-15',
            ]));

        $exporter = \Mockery::mock(ReportExportService::class);
        $exporter->shouldReceive('donations')
            ->once()
            ->with(\Mockery::on(static fn (array $data): bool => $data['filters'] === [
                'from_date' => '2026-04-15',
                'to_date' => '2026-04-15',
            ]
                && $data['summary']['total_donations'] === 1
                && $data['summary']['verified_donations'] === 1
                && $data['summary']['pending_payments'] === 1
                && $data['summary']['rejected_payments'] === 1
                && (float) $data['summary']['verified_donation_amount'] === 900.0
            ))
            ->andReturn(response('%PDF-test'));
        $this->app->instance(ReportExportService::class, $exporter);

        $this->actingAs($admin)
            ->get(route('role.reports.donations.pdf', [
                'roleSlug' => 'super-admin',
                'from_date' => '2026-04-15',
                'to_date' => '2026-04-15',
            ]))
            ->assertOk();
    }

    public function test_donation_report_shows_an_empty_state_when_no_records_match(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();
        $admin = $this->userWithRole('super-admin');

        $this->actingAs($admin)
            ->get(route('role.reports.donations', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Total Donations')
            ->assertSee('MMK 0')
            ->assertSee('No donation records in this date range')
            ->assertSee(route('role.reports.donations.pdf', ['roleSlug' => 'super-admin']), false);

        $this->get(route('role.reports.donations', [
            'roleSlug' => 'super-admin',
            'to_date' => '2026-04-15',
        ]))->assertOk();

        $response = $this->get(route('role.reports.donations.pdf', ['roleSlug' => 'super-admin']));
        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_only_super_admin_and_fund_manager_can_view_donation_reports(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $this->addCurrency();

        foreach (['super-admin', 'fund-manager'] as $roleName) {
            $this->actingAs($this->userWithRole($roleName))
                ->get(route('role.reports.donations', ['roleSlug' => $roleName]))
                ->assertOk()
                ->assertSee('Donation Report')
                ->assertSee(route('role.reports.donations', ['roleSlug' => $roleName]), false)
                ->assertSee('bg-emerald-100 font-semibold text-[#123f35]', false);
            $this->get(route('role.reports.donations.pdf', ['roleSlug' => $roleName]))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }

        $assistanceAdmin = $this->userWithRole('assistant-admin');
        $this->flushSession();
        $this->actingAs($assistanceAdmin)
            ->get(route('role.reports.donations', ['roleSlug' => 'assistant-admin']))
            ->assertForbidden();
        $this->get(route('role.reports.donations.pdf', ['roleSlug' => 'assistant-admin']))
            ->assertForbidden();

        $user = $this->userWithRole('user');
        $this->flushSession();
        $this->actingAs($user)
            ->get(route('role.reports.donations', ['roleSlug' => 'user']))
            ->assertForbidden();
        $this->get(route('role.reports.donations.pdf', ['roleSlug' => 'user']))
            ->assertForbidden();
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
        $statuses = [];
        $category = MasterDataCategory::query()->create([
            'key' => 'payment-status',
            'name' => 'Payment Status',
            'is_active' => true,
        ]);

        foreach (['received', 'pending', 'submitted', 'awaiting_collection', 'rejected'] as $key) {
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
            'project_code' => 'REPORT-'.uniqid(),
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

    private function donation(
        User $donor,
        Project $project,
        MasterDataItem $status,
        string $amount,
        string $donatedAt = '2026-04-10 09:00:00'
    ): Donation {
        return Donation::query()->forceCreate([
            ...(! Donation::query()->exists() ? ['id' => 2] : []),
            'user_id' => $donor->getKey(),
            'project_id' => $project->getKey(),
            'amount' => $amount,
            'status_id' => $status->getKey(),
            'donated_at' => $donatedAt,
        ]);
    }

    private function payment(
        Donation $donation,
        MasterDataItem $status,
        string $amount,
        string $method,
        string $createdAt = '2026-04-10 09:00:00',
        ?string $verifiedAt = null,
        ?string $reference = null
    ): DonationPayment {
        $payment = DonationPayment::query()->make([
            'donation_id' => $donation->getKey(),
            'amount' => $amount,
            'method' => $method,
            'transaction_reference' => $reference,
            'status_id' => $status->getKey(),
            'verified_at' => $verifiedAt,
        ]);
        $payment->created_at = $createdAt;
        $payment->save();

        return $payment;
    }

    private function rejectedPayment(
        Donation $donation,
        MasterDataItem $status,
        string $amount,
        string $method,
        string $reviewedAt = '2026-04-11 10:00:00'
    ): DonationPayment {
        $payment = $this->payment($donation, $status, $amount, $method);
        DonationReview::query()->create([
            'donation_id' => $donation->getKey(),
            'donation_payment_id' => $payment->getKey(),
            'decision' => DonationReview::DECISION_REJECTED,
            'reviewed_at' => $reviewedAt,
        ]);

        return $payment;
    }

    private function userWithRole(string $roleName): User
    {
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
