<?php

namespace Tests\Feature;

use App\Exceptions\FinancialAllocationIntegrityException;
use App\Models\Category;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\OperatingExpense;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\AssistanceDisbursementService;
use App\Services\ProjectFundTotals;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectFundTotalsTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_balance_subtracts_paid_amount_and_keeps_goal_separate(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $donor = User::factory()->create();

        $this->donate($project, $donor, $statuses['donation_received'], '600.00');
        $this->donate($project, $donor, $statuses['donation_pending'], '125.00');
        $this->donate($project, $donor, $statuses['donation_rejected'], '250.00');
        $this->application($project, User::factory()->create(), $statuses['application_approved'], '500.00', '500.00');
        $this->application($project, User::factory()->create(), $statuses['application_pending'], '300.00');

        $summary = app(ProjectFundTotals::class)->summary($project);

        $this->assertSame('1000.00', $summary['goal']);
        $this->assertSame('600.00', $summary['income']);
        $this->assertSame('125.00', $summary['pending_donations']);
        $this->assertSame('300.00', $summary['pending_assistance']);
        $this->assertSame('500.00', $summary['approved_assistance']);
        $this->assertSame('0.00', $summary['paid_assistance']);
        $this->assertSame('500.00', $summary['awaiting_payment']);
        $this->assertSame('600.00', $summary['fund_balance']);
        $this->assertSame('100.00', $summary['available_balance']);
        $globalSummary = app(ProjectFundTotals::class)->globalSummary();
        $this->assertSame('600.00', $globalSummary['income']);
        $this->assertSame('600.00', $globalSummary['fund_balance']);
        $this->assertSame('100.00', $globalSummary['available_balance']);

        $this->get(route('public.projects.show', ['id' => $project->getKey()]))
            ->assertOk()
            ->assertSee('Fundraising Goal')
            ->assertSee('Assistance Paid')
            ->assertSee('Available for Approval')
            ->assertSee('MMK 100.00');

        $adminSummary = Blade::render(
            '<x-project-fund-summary :project="$project" :admin="true" />',
            ['project' => $project]
        );
        $this->assertStringContainsString('Pending assistance requests', $adminSummary);
    }

    public function test_project_target_uses_verified_income_and_zero_targets_are_closed(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $donor = User::factory()->create();

        $this->donate($project, $donor, $statuses['donation_received'], '600.00');
        $this->donate($project, $donor, $statuses['donation_pending'], '400.00');

        $fundTotals = app(ProjectFundTotals::class);
        $this->assertFalse($fundTotals->targetReached($project));

        $this->donate($project, $donor, $statuses['donation_received'], '400.00');
        $this->assertTrue($fundTotals->targetReached($project));
        $this->donate($project, $donor, $statuses['donation_received'], '1.00');
        $this->assertTrue($fundTotals->targetReached($project));

        $project->update(['target_fund_amount' => '0.00']);
        $this->assertTrue($fundTotals->targetReached($project->fresh()));
        $project->update(['target_fund_amount' => '-1.00']);
        $this->assertTrue($fundTotals->targetReached($project->fresh()));
    }

    public function test_project_totals_reconcile_with_global_totals_across_projects(): void
    {
        [$firstProject, $statuses] = $this->projectFixture();
        $secondProject = Project::query()->create([
            'category_id' => $firstProject->category_id,
            'project_code' => 'FUND-'.uniqid(),
            'name' => 'Health support',
            'description' => 'A project supporting health.',
            'target_fund_amount' => '2000.00',
            'status_id' => $firstProject->status_id,
            'created_by' => $firstProject->created_by,
        ]);
        $donor = User::factory()->create();

        $this->donate($firstProject, $donor, $statuses['donation_received'], '600.00');
        $this->donate($firstProject, $donor, $statuses['donation_pending'], '70.00');
        $this->donate($secondProject, $donor, $statuses['donation_received'], '1000.00');
        $this->donate($secondProject, $donor, $statuses['donation_pending'], '125.00');

        $paidFirst = $this->application(
            $firstProject,
            User::factory()->create(),
            $statuses['application_approved'],
            '200.00',
            '200.00'
        );
        $paidFirst->disbursement()->create(['disbursed_at' => now()]);
        $this->application(
            $firstProject,
            User::factory()->create(),
            $statuses['application_pending'],
            '50.00'
        );
        $this->application(
            $secondProject,
            User::factory()->create(),
            $statuses['application_approved'],
            '300.00',
            '300.00'
        );
        $this->application(
            $secondProject,
            User::factory()->create(),
            $statuses['application_pending'],
            '75.00'
        );

        $totals = app(ProjectFundTotals::class);
        $firstSummary = $totals->summary($firstProject);
        $secondSummary = $totals->summary($secondProject);
        $globalSummary = $totals->globalSummary();

        foreach ([
            'income',
            'pending_donations',
            'approved_assistance',
            'paid_assistance',
            'awaiting_payment',
            'fund_balance',
            'available_balance',
        ] as $key) {
            $projectTotalCents = $totals->toCents($firstSummary[$key])
                + $totals->toCents($secondSummary[$key]);
            $this->assertSame(
                $globalSummary[$key],
                $totals->fromCents($projectTotalCents),
                "Project totals did not reconcile with the global {$key}."
            );
        }
    }

    public function test_donation_and_application_id_one_are_excluded_from_project_fund_totals(): void
    {
        [$project, $statuses] = $this->projectFixture(reserveUnresolvedIds: false);
        $donor = User::factory()->create();

        $this->donate($project, $donor, $statuses['donation_received'], '800.00');
        $this->donate($project, $donor, $statuses['donation_received'], '300.00');
        $payments = DonationPayment::query()->orderBy('id')->get();
        DB::table('donation_payments')->where('id', $payments[0]->getKey())->update([
            'general_support_percentage' => 10,
            'general_support_amount' => '80.00',
            'project_fund_amount' => '720.00',
        ]);
        DB::table('donation_payments')->where('id', $payments[1]->getKey())->update([
            'general_support_percentage' => 10,
            'general_support_amount' => '30.00',
            'project_fund_amount' => '270.00',
        ]);

        $excludedApplication = $this->application(
            $project,
            User::factory()->create(),
            $statuses['application_approved'],
            '200.00',
            '200.00'
        );
        $excludedApplication->disbursement()->create(['disbursed_at' => now()]);
        $includedApplication = $this->application(
            $project,
            User::factory()->create(),
            $statuses['application_approved'],
            '100.00',
            '100.00'
        );

        $this->assertSame(1, Donation::query()->whereKey(1)->value('id'));
        $this->assertSame(2, Donation::query()->whereKey(2)->value('id'));
        $this->assertSame(1, FinancialAssistanceApplication::query()->whereKey(1)->value('id'));
        $this->assertSame(2, FinancialAssistanceApplication::query()->whereKey(2)->value('id'));

        $totals = app(ProjectFundTotals::class);
        $summary = $totals->summary($project);
        $global = $totals->globalSummary();

        $this->assertSame('270.00', $summary['income']);
        $this->assertSame('270.00', $global['income']);
        $this->assertSame('300.00', $global['gross_donations']);
        $this->assertSame('30.00', $global['general_support_income']);
        $this->assertSame('100.00', $summary['approved_assistance']);
        $this->assertSame('0.00', $summary['paid_assistance']);
        $this->assertSame('100.00', $summary['awaiting_payment']);
        $this->assertSame('170.00', $summary['available_balance']);

        $includedApplication->disbursement()->create(['disbursed_at' => now()]);
        $this->assertSame('100.00', $totals->summary($project)['paid_assistance']);
        $this->assertSame('170.00', $totals->summary($project)['fund_balance']);
    }

    public function test_donation_id_one_is_excluded_from_pending_project_fund_amounts(): void
    {
        [$project, $statuses] = $this->projectFixture(reserveUnresolvedIds: false);
        $donor = User::factory()->create();
        $this->donate($project, $donor, $statuses['donation_pending'], '900.00');
        $this->donate($project, $donor, $statuses['donation_pending'], '125.00');

        $totals = app(ProjectFundTotals::class);

        $this->assertSame('125.00', $totals->summary($project)['pending_donations']);
        $this->assertSame('125.00', $totals->globalSummary()['pending_donations']);
    }

    public function test_project_fund_uses_saved_allocation_and_keeps_historical_null_payment_gross(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $donor = User::factory()->create();
        $this->donate($project, $donor, $statuses['donation_received'], '1000.00');
        $this->donate($project, $donor, $statuses['donation_received'], '600.00');

        $allocatedPayment = DonationPayment::query()
            ->whereHas('donation', static fn ($donation) => $donation->where('amount', '1000.00'))
            ->firstOrFail();
        DB::table('donation_payments')->where('id', $allocatedPayment->getKey())->update([
            'general_support_percentage' => 10,
            'general_support_amount' => '100.00',
            'project_fund_amount' => '900.00',
        ]);

        $summary = app(ProjectFundTotals::class)->summary($project);

        $this->assertSame('1500.00', $summary['income']);
        $this->assertSame('1600.00', app(ProjectFundTotals::class)->globalSummary()['gross_donations']);
        $this->assertSame('100.00', app(ProjectFundTotals::class)->globalSummary()['general_support_income']);
        $this->assertSame('900.00', $allocatedPayment->fresh()->project_fund_amount);
        $this->assertNull(
            DonationPayment::query()->whereHas('donation', static fn ($donation) => $donation->where('amount', '600.00'))
                ->firstOrFail()->general_support_percentage
        );
    }

    public function test_general_support_uses_allocations_and_deducts_only_paid_operating_expenses(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $donor = User::factory()->create();
        $this->donate($project, $donor, $statuses['donation_received'], '1000.00');
        $this->donate($project, $donor, $statuses['donation_received'], '600.00');

        $allocatedPayment = DonationPayment::query()
            ->whereHas('donation', static fn ($donation) => $donation->where('amount', '1000.00'))
            ->firstOrFail();
        DB::table('donation_payments')->where('id', $allocatedPayment->getKey())->update([
            'general_support_percentage' => 10,
            'general_support_amount' => '100.00',
            'project_fund_amount' => '900.00',
        ]);

        $expenseStatuses = MasterDataCategory::query()->create([
            'key' => 'operating-expense-status', 'name' => 'Operating Expense Status', 'is_active' => true,
        ]);
        $paidStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $expenseStatuses->getKey(), 'key' => 'paid', 'value' => 'Paid', 'label' => 'Paid', 'is_active' => true,
        ]);
        $approvedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $expenseStatuses->getKey(), 'key' => 'approved', 'value' => 'Approved', 'label' => 'Approved', 'is_active' => true,
        ]);
        $otherExpenseStatuses = collect(['draft', 'pending', 'rejected', 'cancelled'])->mapWithKeys(
            static fn (string $key): array => [$key => MasterDataItem::query()->create([
                'master_data_category_id' => $expenseStatuses->getKey(), 'key' => $key,
                'value' => ucfirst($key), 'label' => ucfirst($key), 'is_active' => true,
            ])]
        );
        $paidExpense = OperatingExpense::query()->create([
            'category_id' => $paidStatus->getKey(), 'status_id' => $paidStatus->getKey(),
            'title' => 'Paid expense', 'description' => 'Test expense', 'amount' => '25.00',
            'expense_date' => today(), 'payee_name' => 'Test payee', 'created_by' => $donor->getKey(),
        ]);
        $paidExpense->payment()->create([
            'amount' => '25.00', 'payment_method' => 'cash', 'payment_date' => today(), 'recorded_by' => $donor->getKey(),
        ]);
        foreach ([['approved', $approvedStatus, '40.00'], ...$otherExpenseStatuses
            ->map(static fn (MasterDataItem $status): array => [$status->key, $status, '15.00'])->all()] as [$label, $status, $amount]) {
            $nonPaidExpense = OperatingExpense::query()->create([
                'category_id' => $status->getKey(), 'status_id' => $status->getKey(),
                'title' => ucfirst($label).' expense', 'description' => 'Must not reduce balance', 'amount' => $amount,
                'expense_date' => today(), 'payee_name' => 'Test payee', 'created_by' => $donor->getKey(),
            ]);
            $nonPaidExpense->payment()->create([
                'amount' => $amount, 'payment_method' => 'cash', 'payment_date' => today(), 'recorded_by' => $donor->getKey(),
            ]);
        }

        $totals = app(ProjectFundTotals::class);
        $global = $totals->globalSummary();

        $this->assertSame('1500.00', $global['income']);
        $this->assertSame('100.00', $global['general_support_income']);
        $this->assertSame('25.00', $global['paid_operating_expenses']);
        $this->assertSame('75.00', $global['general_support_balance']);
        $this->assertSame('1500.00', $totals->summary($project)['income']);
    }

    public function test_incomplete_verified_allocation_snapshot_fails_financial_calculation(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $this->donate($project, User::factory()->create(), $statuses['donation_received'], '100.00');
        $payment = DonationPayment::query()
            ->whereHas('donation', static fn ($donation) => $donation->where('amount', '100.00'))
            ->firstOrFail();
        DB::table('donation_payments')->where('id', $payment->getKey())->update([
            'general_support_percentage' => 10,
            'general_support_amount' => '10.00',
        ]);

        $this->expectException(FinancialAllocationIntegrityException::class);
        app(ProjectFundTotals::class)->globalSummary();
    }

    public function test_invalid_or_inconsistent_verified_allocation_snapshot_fails_financial_calculation(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $this->donate($project, User::factory()->create(), $statuses['donation_received'], '100.00');
        $payment = DonationPayment::query()
            ->whereHas('donation', static fn ($donation) => $donation->where('amount', '100.00'))
            ->firstOrFail();
        DB::table('donation_payments')->where('id', $payment->getKey())->update([
            'general_support_percentage' => 101,
            'general_support_amount' => '20.00',
            'project_fund_amount' => '80.00',
        ]);

        $this->expectException(FinancialAllocationIntegrityException::class);
        app(ProjectFundTotals::class)->globalSummary();
    }

    public function test_snapshot_integrity_accepts_historical_and_valid_values_and_rejects_every_invalid_shape(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $this->donate($project, User::factory()->create(), $statuses['donation_received'], '10000.05');
        $payment = DonationPayment::query()
            ->whereHas('donation', static fn ($donation) => $donation->where('amount', '10000.05'))
            ->firstOrFail();
        $totals = app(ProjectFundTotals::class);

        $this->assertSame('10000.05', $totals->summary($project)['income']);
        $this->assertSame('0.00', $totals->globalSummary()['general_support_income']);

        DB::table('donation_payments')->where('id', $payment->getKey())->update([
            'general_support_percentage' => 10,
            'general_support_amount' => '1000.01',
            'project_fund_amount' => '9000.04',
        ]);
        $this->assertSame('9000.04', $totals->summary($project)['income']);
        $this->assertSame('1000.01', $totals->globalSummary()['general_support_income']);

        $invalidSnapshots = [
            'only percentage populated' => [10, null, null],
            'only General Support amount populated' => [null, '1000.01', null],
            'only Project Fund amount populated' => [null, null, '9000.04'],
            'percentage and general support populated' => [10, '1000.01', null],
            'percentage and project fund populated' => [10, null, '9000.04'],
            'negative general support amount' => [10, '-1000.00', '11000.05'],
            'negative project fund amount' => [10, '11000.05', '-1000.00'],
            'percentage below allowed minimum' => [9, '900.00', '9100.05'],
            'percentage above allowed maximum' => [101, '10100.05', '-100.00'],
            'snapshot amounts do not equal the payment amount' => [10, '1000.01', '9000.03'],
            'snapshot does not match canonical allocation rounding' => [10, '1000.00', '9000.05'],
        ];

        foreach ($invalidSnapshots as $description => [$percentage, $generalSupportAmount, $projectFundAmount]) {
            DB::table('donation_payments')->where('id', $payment->getKey())->update([
                'general_support_percentage' => $percentage,
                'general_support_amount' => $generalSupportAmount,
                'project_fund_amount' => $projectFundAmount,
            ]);

            try {
                $totals->globalSummary();
                $this->fail("The {$description} snapshot must fail financial calculations.");
            } catch (FinancialAllocationIntegrityException $exception) {
                $this->assertNotSame('', $exception->getMessage());
            }
        }
    }

    public function test_disbursement_page_uses_assistance_totals_and_eager_loads_its_relations(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $paidApplication = $this->application(
            $project,
            User::factory()->create(),
            $statuses['application_approved'],
            '250.00',
            '250.00'
        );
        $paidApplication->disbursement()->create(['disbursed_at' => now()]);
        $this->application(
            $project,
            User::factory()->create(),
            $statuses['application_approved'],
            '350.00',
            '350.00'
        );
        $this->donate($project, User::factory()->create(), $statuses['donation_received'], '900.00');
        $this->donate($project, User::factory()->create(), $statuses['donation_pending'], '125.00');

        $fundTotals = app(ProjectFundTotals::class);
        $globalTotals = $fundTotals->globalSummary();
        $assistanceTotals = $fundTotals->assistanceSummary();
        $this->assertSame('350.00', $assistanceTotals['awaiting_payment']);
        $this->assertSame($globalTotals['awaiting_payment'], $assistanceTotals['awaiting_payment']);

        $user = $this->userWithPermission('manage disbursements');
        $donationQueries = 0;
        $relationQueries = [
            'projects' => 0,
            'users' => 0,
            'statuses' => 0,
            'disbursements' => 0,
        ];
        DB::listen(function (QueryExecuted $query) use (&$donationQueries, &$relationQueries): void {
            $sql = strtolower(str_replace(['"', '`'], '', $query->sql));

            if (str_contains($sql, 'from donations') || str_contains($sql, 'from donation_payments')) {
                $donationQueries++;
            }

            foreach ([
                'projects' => 'from projects where projects.id in',
                'users' => 'from users where users.id in',
                'statuses' => 'from master_data_items where master_data_items.id in',
                'disbursements' => 'from assistance_disbursements where assistance_disbursements.financial_assistance_application_id in',
            ] as $relation => $sqlFragment) {
                if (str_contains($sql, $sqlFragment)) {
                    $relationQueries[$relation]++;
                }
            }
        });

        $this->actingAs($user)
            ->get(route('financial-assistance-applications.disbursements.index', ['status' => 'all']))
            ->assertOk()
            ->assertViewHas('disbursementSummary', static function (array $summary): bool {
                return $summary['awaiting_amount'] === '350.00'
                    && $summary['paid_amount'] === '250.00';
            })
            ->assertViewHas('applications', static function ($applications): bool {
                return $applications->count() === 2
                    && $applications->getCollection()->every(
                        static function (FinancialAssistanceApplication $application): bool {
                            return $application->relationLoaded('project')
                                && $application->relationLoaded('user')
                                && $application->relationLoaded('status')
                                && $application->relationLoaded('disbursement');
                        }
                    );
            });

        $this->assertSame(0, $donationQueries, 'The disbursement page must not query donation totals.');
        $this->assertSame([
            'projects' => 1,
            'users' => 1,
            'statuses' => 1,
            'disbursements' => 1,
        ], $relationQueries, 'Index relationships should be eager-loaded in one query each.');

        $detail = app(AssistanceDisbursementService::class)
            ->findForDisbursement((int) $paidApplication->getKey());
        $this->assertTrue($detail->relationLoaded('project'));
        $this->assertTrue($detail->relationLoaded('user'));
        $this->assertTrue($detail->relationLoaded('status'));
        $this->assertTrue($detail->relationLoaded('reviewer'));
        $this->assertTrue($detail->relationLoaded('disbursement'));
        $this->assertTrue($detail->disbursement->relationLoaded('disburser'));
    }

    public function test_verified_donation_income_counts_each_donation_once_across_payment_attempts(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $donor = User::factory()->create();
        $donation = Donation::query()->create([
            'user_id' => $donor->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '600.00',
            'status_id' => $statuses['donation_received']->getKey(),
            'donated_at' => now(),
        ]);

        foreach ([1, 2] as $_attempt) {
            DonationPayment::query()->create([
                'donation_id' => $donation->getKey(),
                'amount' => '600.00',
                'method' => 'kpay',
                'status_id' => $statuses['donation_received']->getKey(),
                'verified_at' => now(),
            ]);
        }

        $this->assertSame(
            '600.00',
            app(ProjectFundTotals::class)->summary($project)['income']
        );
    }

    public function test_received_donation_without_received_payment_is_excluded_and_identified_read_only(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $donor = User::factory()->create();
        $donation = Donation::query()->create([
            'user_id' => $donor->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '600.00',
            'status_id' => $statuses['donation_received']->getKey(),
            'donated_at' => now(),
        ]);
        $rejectedPayment = DonationPayment::query()->create([
            'donation_id' => $donation->getKey(),
            'amount' => '600.00',
            'method' => 'kpay',
            'status_id' => $statuses['donation_rejected']->getKey(),
        ]);
        $unverifiedReceivedDonation = Donation::query()->create([
            'user_id' => $donor->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '450.00',
            'status_id' => $statuses['donation_received']->getKey(),
            'donated_at' => now(),
        ]);
        DonationPayment::query()->create([
            'donation_id' => $unverifiedReceivedDonation->getKey(),
            'amount' => '450.00',
            'method' => 'cash',
            'status_id' => $statuses['donation_received']->getKey(),
        ]);
        DonationPayment::query()->create([
            'donation_id' => $donation->getKey(),
            'amount' => '600.00',
            'method' => 'cash',
            'status_id' => $statuses['donation_pending']->getKey(),
        ]);
        $permission = Permission::query()->create([
            'name' => 'view payments',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->create([
            'name' => 'donation-reviewer',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);
        $reviewer = User::factory()->create();
        $reviewer->assignRole($role);

        $this->assertSame('0.00', app(ProjectFundTotals::class)->globalSummary()['income']);

        $this->actingAs($reviewer)
            ->get(route('role.donations.index', [
                'roleSlug' => 'donation-reviewer',
                'legacy_missing_payment' => '1',
            ]))
            ->assertOk()
            ->assertDontSee('1 received donation records have no received payment record')
            ->assertSee('Received donations without a received payment record')
            ->assertSee('MMK 0.00');

        $this->assertDatabaseHas('donations', [
            'id' => $donation->getKey(),
            'status_id' => $statuses['donation_received']->getKey(),
        ]);
        $this->assertDatabaseHas('donation_payments', [
            'id' => $rejectedPayment->getKey(),
            'status_id' => $statuses['donation_rejected']->getKey(),
        ]);
    }

    public function test_approval_amounts_use_whole_mmk_and_default_to_the_full_requested_amount(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $donor = User::factory()->create();
        $this->donate($project, $donor, $statuses['donation_received'], '350000.75');
        $application = $this->application(
            $project,
            User::factory()->create(),
            $statuses['application_pending'],
            '300000.00'
        );
        $largerRequest = $this->application(
            $project,
            User::factory()->create(),
            $statuses['application_pending'],
            '50000.00'
        );
        $reviewer = $this->userWithPermission('review assistance applications');

        $this->actingAs($reviewer)
            ->get(route('financial-assistance-applications.review.show', ['id' => $application->getKey()]))
            ->assertOk()
            ->assertSee('max="300000"', false)
            ->assertSee('step="1"', false)
            ->assertSee('value="300000"', false)
            ->assertSee('Up to MMK 300,000.00');

        $this->actingAs($reviewer)
            ->get(route('financial-assistance-applications.review.show', ['id' => $largerRequest->getKey()]))
            ->assertOk()
            ->assertSee('max="50000"', false)
            ->assertSee('value="50000"', false)
            ->assertSee('Up to MMK 50,000.00');

        $this->from(route('financial-assistance-applications.review.show', ['id' => $application->getKey()]))
            ->actingAs($reviewer)
            ->patch(route('financial-assistance-applications.approve', $application), [
                'approved_amount' => '299999.78',
            ])
            ->assertRedirect(route('financial-assistance-applications.review.show', ['id' => $application->getKey()]))
            ->assertSessionHasErrors([
                'approved_amount' => 'The approved amount must be a whole MMK amount.',
            ]);

        $this->get(route('financial-assistance-applications.review.show', ['id' => $application->getKey()]))
            ->assertOk()
            ->assertSee('value="300000"', false)
            ->assertDontSee('value="299999.78"', false);

        $this->assertSame(
            $statuses['application_pending']->getKey(),
            $application->fresh()->status_id
        );
    }

    public function test_reviewer_approves_a_single_partial_amount_limited_by_fund_balance(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $donor = User::factory()->create();
        $applicant = User::factory()->create();
        $this->donate($project, $donor, $statuses['donation_received'], '500.00');
        $application = $this->application($project, $applicant, $statuses['application_pending'], '1000.00');
        $reviewer = $this->userWithPermission('review assistance applications');

        $this->actingAs($reviewer)
            ->get(route('financial-assistance-applications.review.show', ['id' => $application->getKey()]))
            ->assertOk()
            ->assertSee('One-time approved amount')
            ->assertSee('Up to MMK 500.00');

        $this->actingAs($reviewer)
            ->patch(route('financial-assistance-applications.approve', $application), [
                'approved_amount' => '200.00',
            ])
            ->assertRedirect(route('financial-assistance-applications.review.show', ['id' => $application->getKey()]))
            ->assertSessionHas('success', 'Application approved. The amount is reserved until payment is marked as paid.');

        $application->refresh();
        $this->assertSame('200.00', $application->approved_amount);
        $this->assertSame($statuses['application_approved']->getKey(), $application->status_id);
        $summary = app(ProjectFundTotals::class)->summary($project);
        $this->assertSame('500.00', $summary['fund_balance']);
        $this->assertSame('200.00', $summary['awaiting_payment']);
        $this->assertSame('300.00', $summary['available_balance']);

        $this->actingAs($reviewer)
            ->patch(route('financial-assistance-applications.approve', $application), [
                'approved_amount' => '200.00',
            ])
            ->assertSessionHasErrors('approved_amount');

        $this->actingAs($applicant)
            ->patch(route('financial-assistance-applications.confirm-receipt', $application))
            ->assertSessionHasErrors('receipt');

        $this->actingAs($reviewer)
            ->patch(route('financial-assistance-applications.mark-paid', $application))
            ->assertForbidden();

        $this->actingAs($applicant)
            ->post(route('financial-assistance-applications.payment-selection', $application), [
                'payment_method' => 'collection',
                'contact_phone' => '+1 555 0100',
            ])
            ->assertSessionHas('success', 'Payment method saved. The administrator will process the payment.');

        $this->actingAs($reviewer)
            ->get(route('financial-assistance-applications.review.show', ['id' => $application->getKey()]))
            ->assertOk()
            ->assertDontSee('Mark as paid');

        $disburser = $this->userWithPermission('manage disbursements');
        $this->actingAs($disburser)
            ->patch(route('financial-assistance-applications.mark-paid', $application))
            ->assertRedirect(route('financial-assistance-applications.disbursements.show', ['id' => $application->getKey()]));

        $application->refresh();
        $this->assertNotNull($application->disbursement?->disbursed_at);
        $this->assertNull($application->disbursement?->received_at);
        $this->actingAs($disburser)
            ->patch(route('financial-assistance-applications.mark-paid', $application))
            ->assertSessionHasErrors('payment');

        $this->actingAs($disburser)
            ->get(route('financial-assistance-applications.disbursements.show', ['id' => $application->getKey()]))
            ->assertOk()
            ->assertSee('Waiting for the applicant to confirm receipt.');
        $summary = app(ProjectFundTotals::class)->summary($project);
        $this->assertSame('300.00', $summary['fund_balance']);
        $this->assertSame('0.00', $summary['awaiting_payment']);
        $this->assertSame('300.00', $summary['available_balance']);

        $this->actingAs($applicant)
            ->get(route('financial-assistance-applications.show', ['id' => $application->getKey()]))
            ->assertOk()
            ->assertSee('I have received the full amount');

        $this->actingAs($applicant)
            ->post(route('financial-assistance-applications.payment-selection', $application), [
                'payment_method' => 'collection',
                'contact_phone' => '+1 555 0100',
            ])
            ->assertSessionHasErrors('payment_method');

        $this->actingAs($applicant)
            ->patch(route('financial-assistance-applications.confirm-receipt', $application))
            ->assertSessionHas('success', 'Receipt confirmed. Thank you.');

        $application->refresh();
        $this->assertNotNull($application->disbursement?->received_at);
        $summary = app(ProjectFundTotals::class)->summary($project);
        $this->assertSame('300.00', $summary['fund_balance']);
        $this->assertSame('0.00', $summary['awaiting_payment']);
        $this->assertSame('300.00', $summary['available_balance']);

        $this->actingAs($applicant)
            ->patch(route('financial-assistance-applications.confirm-receipt', $application))
            ->assertSessionHasErrors('receipt');
    }

    public function test_approval_is_rejected_if_amount_exceeds_received_funds_or_request(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $donor = User::factory()->create();
        $this->donate($project, $donor, $statuses['donation_received'], '500.00');
        $application = $this->application(
            $project,
            User::factory()->create(),
            $statuses['application_pending'],
            '1000.00'
        );
        $reviewer = $this->userWithPermission('review assistance applications');

        $this->actingAs($reviewer)
            ->patch(route('financial-assistance-applications.approve', $application), [
                'approved_amount' => '501.00',
            ])
            ->assertSessionHasErrors('approved_amount');

        $this->actingAs($reviewer)
            ->patch(route('financial-assistance-applications.approve', $application), [
                'approved_amount' => '1001.00',
            ])
            ->assertSessionHasErrors([
                'approved_amount' => 'The approved amount cannot exceed the requested amount.',
            ]);

        $this->assertSame(
            $statuses['application_pending']->getKey(),
            $application->fresh()->status_id
        );
        $this->assertSame('500.00', app(ProjectFundTotals::class)->summary($project)['available_balance']);

        $this->actingAs(User::factory()->create())
            ->patch(route('financial-assistance-applications.approve', $application), [
                'approved_amount' => '200.00',
            ])
            ->assertForbidden();
    }

    public function test_reviewer_can_approve_the_full_request_in_one_allocation(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $donor = User::factory()->create();
        $this->donate($project, $donor, $statuses['donation_received'], '1500.00');
        $application = $this->application(
            $project,
            User::factory()->create(),
            $statuses['application_pending'],
            '1000.00'
        );
        $reviewer = $this->userWithPermission('review assistance applications');

        $this->actingAs($reviewer)
            ->patch(route('financial-assistance-applications.approve', $application), [
                'approved_amount' => '1000.00',
            ])
            ->assertRedirect(route('financial-assistance-applications.review.show', ['id' => $application->getKey()]));

        $this->assertSame('1000.00', $application->fresh()->approved_amount);
        $this->assertSame('500.00', app(ProjectFundTotals::class)->summary($project)['available_balance']);
    }

    public function test_role_prefixed_assistance_actions_bind_application_after_role_slug(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $donor = User::factory()->create();
        $applicant = User::factory()->create();
        $this->donate($project, $donor, $statuses['donation_received'], '500.00');
        $application = $this->application($project, $applicant, $statuses['application_pending'], '400.00');

        $permission = Permission::query()->create([
            'name' => 'review assistance applications',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);
        $role->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'manage disbursements',
            'guard_name' => 'web',
        ]));
        $reviewer = User::factory()->create();
        $reviewer->assignRole($role);
        $roleParameters = [
            'roleSlug' => 'super-admin',
            'application' => $application,
        ];

        $this->actingAs($reviewer)
            ->patch(route('role.financial-assistance-applications.approve', $roleParameters), [
                'approved_amount' => '200.00',
            ])
            ->assertRedirect(route('role.financial-assistance-applications.review.show', [
                'roleSlug' => 'super-admin',
                'id' => $application->getKey(),
            ]));

        $this->actingAs($applicant)
            ->post(route('financial-assistance-applications.payment-selection', $application), [
                'payment_method' => 'collection',
                'contact_phone' => '+1 555 0100',
            ]);

        $this->actingAs($reviewer)
            ->patch(route('role.financial-assistance-applications.mark-paid', $roleParameters))
            ->assertRedirect(route('role.financial-assistance-applications.disbursements.show', [
                'roleSlug' => 'super-admin',
                'id' => $application->getKey(),
            ]));

        $this->assertNotNull($application->fresh()->disbursement?->disbursed_at);
    }

    private function projectFixture(bool $reserveUnresolvedIds = true): array
    {
        $projectStatusCategory = $this->masterCategory('project-status');
        $categoryStatusCategory = $this->masterCategory('category-status');
        $paymentStatusCategory = $this->masterCategory('payment-status');
        $applicationStatusCategory = $this->masterCategory('financial-assistance-application-status');
        $currencyCategory = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'currency'],
            ['name' => 'Currency', 'is_active' => true]
        );

        $projectActive = $this->masterItem($projectStatusCategory, 'active');
        $categoryActive = $this->masterItem($categoryStatusCategory, 'active');
        $donationReceived = $this->masterItem($paymentStatusCategory, 'received');
        $donationPending = $this->masterItem($paymentStatusCategory, 'pending');
        $donationSubmitted = $this->masterItem($paymentStatusCategory, 'submitted');
        $donationRejected = $this->masterItem($paymentStatusCategory, 'rejected');
        $applicationPending = $this->masterItem($applicationStatusCategory, 'pending');
        $applicationApproved = $this->masterItem($applicationStatusCategory, 'approved');
        $applicationRejected = $this->masterItem($applicationStatusCategory, 'rejected');
        MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $currencyCategory->getKey(), 'key' => 'mmk'],
            ['value' => 'MMK', 'label' => 'Myanmar Kyat', 'is_active' => true]
        );

        $owner = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Education',
            'description' => 'Education assistance.',
            'created_by' => $owner->getKey(),
            'status_id' => $categoryActive->getKey(),
        ]);
        $project = Project::query()->create([
            'category_id' => $category->getKey(),
            'project_code' => 'FUND-'.uniqid(),
            'name' => 'Education support',
            'description' => 'A project supporting education.',
            'target_fund_amount' => '1000.00',
            'status_id' => $projectActive->getKey(),
            'created_by' => $owner->getKey(),
        ]);

        if ($reserveUnresolvedIds) {
            Donation::query()->create([
                'user_id' => $owner->getKey(),
                'project_id' => $project->getKey(),
                'amount' => '1.00',
                'status_id' => $donationRejected->getKey(),
                'donated_at' => now(),
            ]);
            FinancialAssistanceApplication::query()->create([
                'project_id' => $project->getKey(),
                'user_id' => $owner->getKey(),
                'status_id' => $applicationRejected->getKey(),
                'requested_amount' => '1.00',
                'contact_phone' => '+1 555 0100',
                'home_address' => '1 Test Road',
                'family_member_count' => 1,
                'reason' => 'Reserved ID 1 financial fixture.',
            ]);
        }

        return [
            $project,
            [
                'donation_received' => $donationReceived,
                'donation_pending' => $donationPending,
                'donation_submitted' => $donationSubmitted,
                'donation_rejected' => $donationRejected,
                'application_pending' => $applicationPending,
                'application_approved' => $applicationApproved,
            ],
        ];
    }

    private function donate(Project $project, User $donor, MasterDataItem $status, string $amount): void
    {
        $donation = Donation::query()->create([
            'user_id' => $donor->getKey(),
            'project_id' => $project->getKey(),
            'amount' => $amount,
            'status_id' => $status->getKey(),
            'donated_at' => now(),
        ]);
        $paymentStatusKey = match ($status->key) {
            'received' => 'received',
            'rejected' => 'rejected',
            default => 'submitted',
        };
        $paymentStatusId = $paymentStatusKey === $status->key
            ? $status->getKey()
            : MasterDataCategory::query()
                ->where('key', 'payment-status')
                ->firstOrFail()
                ->items()
                ->where('key', $paymentStatusKey)
                ->value('id');

        DonationPayment::query()->create([
            'donation_id' => $donation->getKey(),
            'amount' => $amount,
            'method' => 'kpay',
            'status_id' => $paymentStatusId,
            'verified_at' => $paymentStatusKey === 'received' ? now() : null,
        ]);
    }

    private function application(
        Project $project,
        User $applicant,
        MasterDataItem $status,
        string $requestedAmount,
        ?string $approvedAmount = null
    ): FinancialAssistanceApplication {
        return FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => $applicant->getKey(),
            'status_id' => $status->getKey(),
            'requested_amount' => $requestedAmount,
            'approved_amount' => $approvedAmount,
            'contact_phone' => '+1 555 0100',
            'home_address' => '123 Example Street',
            'family_member_count' => 2,
            'reason' => 'Education costs.',
        ]);
    }

    private function masterCategory(string $key): MasterDataCategory
    {
        return MasterDataCategory::query()->create([
            'key' => $key,
            'name' => str($key)->headline()->toString(),
            'is_active' => true,
        ]);
    }

    private function masterItem(MasterDataCategory $category, string $key): MasterDataItem
    {
        $value = str($key)->headline()->toString();

        return MasterDataItem::query()->create([
            'master_data_category_id' => $category->getKey(),
            'key' => $key,
            'value' => $value,
            'label' => $value,
            'is_active' => true,
        ]);
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => $permissionName,
            'guard_name' => 'web',
        ]);
        $role = Role::query()->firstOrCreate([
            'name' => 'test-'.$permissionName,
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
