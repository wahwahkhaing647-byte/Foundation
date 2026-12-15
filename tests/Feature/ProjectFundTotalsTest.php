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
use App\Services\ProjectFundTotals;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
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
            ]);
        }

        $this->assertSame(
            '600.00',
            app(ProjectFundTotals::class)->summary($project)['income']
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
            ->assertSessionHasErrors('payment');

        $this->actingAs($applicant)
            ->post(route('financial-assistance-applications.payment-selection', $application), [
                'payment_method' => 'collection',
                'contact_phone' => '+1 555 0100',
            ])
            ->assertSessionHas('success', 'Payment method saved. The administrator will process the payment.');

        $this->actingAs($reviewer)
            ->get(route('financial-assistance-applications.review.show', ['id' => $application->getKey()]))
            ->assertOk()
            ->assertSee('Mark as paid');

        $this->actingAs($reviewer)
            ->patch(route('financial-assistance-applications.mark-paid', $application))
            ->assertRedirect(route('financial-assistance-applications.review.show', ['id' => $application->getKey()]));

        $application->refresh();
        $this->assertNotNull($application->disbursed_at);
        $this->assertNull($application->received_at);
        $this->actingAs($reviewer)
            ->patch(route('financial-assistance-applications.mark-paid', $application))
            ->assertSessionHasErrors('payment');

        $this->actingAs($reviewer)
            ->get(route('financial-assistance-applications.review.show', ['id' => $application->getKey()]))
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
        $this->assertNotNull($application->received_at);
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
                'approved_amount' => '1000.01',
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
            ->assertRedirect(route('role.financial-assistance-applications.review.show', [
                'roleSlug' => 'super-admin',
                'id' => $application->getKey(),
            ]));

        $this->assertNotNull($application->fresh()->disbursed_at);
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
        $user = User::factory()->create();
        $user->givePermissionTo($permission);

        return $user;
    }
}
