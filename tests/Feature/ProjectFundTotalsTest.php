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
            '400000.00'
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
            ->assertSee('max="350000"', false)
            ->assertSee('value="350000"', false)
            ->assertSee('Up to MMK 350,000.00');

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

    private function projectFixture(): array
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
