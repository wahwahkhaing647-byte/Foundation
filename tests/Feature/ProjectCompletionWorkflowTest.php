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
use App\Services\Donations;
use App\Services\FinancialAssistanceApplicationService;
use App\Services\ProjectCompletionService;
use App\Services\ProjectFundTotals;
use App\Support\AdminDashboardAccess;
use Database\Seeders\MessageSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ProjectCompletionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MessageSeeder::class);
    }

    public function test_applications_are_accepted_after_the_deadline_while_funds_remain(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $this->fundProject($project, '5000.00');
        $project->update(['application_deadline' => today()->subDay()]);
        $applicant = $this->userWithPermission('submit assistance applications');

        $this->actingAs($applicant)
            ->get(route('financial-assistance-applications.create', $project))
            ->assertOk()
            ->assertSee($project->name);

        $this->actingAs($applicant)
            ->post(route('financial-assistance-applications.store', $project), $this->applicationData())
            ->assertRedirect()
            ->assertSessionHas('success', 'Created successfully')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('financial_assistance_applications', [
            'project_id' => $project->getKey(),
            'user_id' => $applicant->getKey(),
            'status_id' => $statuses['pending']->getKey(),
        ]);
    }

    public function test_applications_are_blocked_when_available_project_funds_are_zero(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $this->fundProject($project, '1000.00');
        $this->makeApplication($project, $statuses['approved'], '1000.00', '1000.00');
        $applicant = $this->userWithPermission('submit assistance applications');

        $this->actingAs($applicant)
            ->post(route('financial-assistance-applications.store', $project), $this->applicationData())
            ->assertSessionHasErrors('project');

        $this->assertDatabaseCount('financial_assistance_applications', 2);
    }

    public function test_completed_projects_reject_new_assistance_and_donation_submissions(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $this->fundProject($project, '1000.00');
        $project->forceFill([
            'completed_at' => now(),
            'completed_by' => User::factory()->create()->getKey(),
            'completion_balance' => '1000.00',
            'status_id' => $statuses['inactive']->getKey(),
        ])->save();
        $applicant = $this->userWithPermission('submit assistance applications');

        $this->actingAs($applicant)
            ->post(route('financial-assistance-applications.store', $project), $this->applicationData())
            ->assertSessionHasErrors('project');

        try {
            app(Donations::class)->store(User::factory()->create(), $project, [
                'amount' => '100.00',
                'payment_method' => 'kpay',
                'general_support_percentage' => 10,
            ]);
            $this->fail('Completed projects must reject new donation submissions.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertDatabaseCount('donations', 1);
        $this->assertDatabaseCount('financial_assistance_applications', 1);
    }

    public function test_approval_reserves_other_pending_applications_before_committing_funds(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $this->fundProject($project, '1000.00');
        $admin = $this->userWithPermission('review assistance applications');
        $first = $this->makeApplication($project, $statuses['pending'], '800.00');
        $second = $this->makeApplication($project, $statuses['pending'], '800.00');
        $service = app(FinancialAssistanceApplicationService::class);

        try {
            $service->approve((int) $first->getKey(), $admin, null, 800);
            $this->fail('Approval must reserve funds for the other pending application.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('approved_amount', $exception->errors());
        }

        $service->approve((int) $first->getKey(), $admin, null, 200);
        $service->approve((int) $second->getKey(), $admin, null, 800);

        $this->assertSame('1000.00', app(ProjectFundTotals::class)->fromCents(
            app(ProjectFundTotals::class)->toCents($first->fresh()->approved_amount)
                + app(ProjectFundTotals::class)->toCents($second->fresh()->approved_amount)
        ));
    }

    public function test_completion_is_blocked_while_pending_applications_exist(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $this->fundProject($project, '3000.00');
        $admin = $this->userWithPermission('manage projects');
        $this->makeApplication($project, $statuses['pending'], '500.00');

        try {
            app(ProjectCompletionService::class)->complete($project, $admin, $this->confirmations());
            $this->fail('Pending applications must block project completion.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('pending applications', implode(' ', $exception->errors()['project']));
        }

        $this->assertNull($project->fresh()->completed_at);
    }

    public function test_authorized_admin_can_open_the_completion_review_interface(): void
    {
        [$project] = $this->projectFixture();
        $this->fundProject($project, '2500.00');
        $admin = $this->userWithPermission('manage projects');
        $role = $admin->roles()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('role.projects.completion-review', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
                'project' => $project->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Completion review')
            ->assertSee('Verified Project Fund')
            ->assertSee('Project completion is explicitly confirmed')
            ->assertSee('2,500.00');

        $this->actingAs($admin)
            ->post(route('role.projects.complete', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
                'project' => $project->getKey(),
            ]), [
                'activities_finished' => '1',
                'financial_records_checked' => '1',
                'confirm_completion' => '1',
            ])
            ->assertRedirect(route('role.projects.show', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
                'id' => $project->getKey(),
            ]))
            ->assertSessionHas('success');

        $this->assertTrue($project->fresh()->isCompleted());
    }

    public function test_completion_is_blocked_while_approved_applications_are_unpaid(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $this->fundProject($project, '3000.00');
        $admin = $this->userWithPermission('manage projects');
        $this->makeApplication($project, $statuses['approved'], '500.00', '500.00');

        try {
            app(ProjectCompletionService::class)->complete($project, $admin, $this->confirmations());
            $this->fail('Unpaid approved applications must block project completion.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Pay all approved applications', implode(' ', $exception->errors()['project']));
        }
    }

    public function test_completion_is_blocked_while_disbursement_records_are_unresolved(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $this->fundProject($project, '3000.00');
        $admin = $this->userWithPermission('manage projects');
        $application = $this->makeApplication($project, $statuses['approved'], '500.00', '500.00');
        $application->disbursement()->create(['payment_method' => 'collection']);

        try {
            app(ProjectCompletionService::class)->complete($project, $admin, $this->confirmations());
            $this->fail('Unresolved disbursements must block project completion.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('outstanding disbursements', implode(' ', $exception->errors()['project']));
        }
    }

    public function test_completion_records_a_nonzero_balance_and_preserves_financial_history(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $donation = $this->fundProject($project, '5000.00');
        $admin = $this->userWithPermission('manage projects');
        $application = $this->makeApplication($project, $statuses['approved'], '1000.00', '1000.00');
        $disbursement = $application->disbursement()->create([
            'payment_method' => 'collection',
            'disbursed_at' => now(),
            'disbursed_by' => $admin->getKey(),
        ]);
        $originalDonation = $donation->fresh()->toArray();
        $originalApplication = $application->fresh()->toArray();
        $originalDisbursement = $disbursement->fresh()->toArray();

        $completed = app(ProjectCompletionService::class)->complete(
            $project,
            $admin,
            $this->confirmations()
        );

        $this->assertTrue($completed->isCompleted());
        $this->assertSame('4000.00', $completed->completion_balance);
        $this->assertSame($admin->getKey(), $completed->completed_by);
        $this->assertSame($originalDonation, $donation->fresh()->toArray());
        $this->assertSame($originalApplication, $application->fresh()->toArray());
        $this->assertSame($originalDisbursement, $disbursement->fresh()->toArray());
    }

    public function test_users_without_project_management_permission_cannot_review_or_complete_projects(): void
    {
        [$project] = $this->projectFixture();
        $user = User::factory()->create();

        try {
            app(ProjectCompletionService::class)->review($project, $user);
            $this->fail('Unauthorized users must not initiate completion review.');
        } catch (AuthorizationException) {
            $this->assertFalse($project->isCompleted());
        }

        try {
            app(ProjectCompletionService::class)->complete($project, $user, $this->confirmations());
            $this->fail('Unauthorized users must not complete projects.');
        } catch (AuthorizationException) {
            $this->assertFalse($project->fresh()->isCompleted());
        }
    }

    private function projectFixture(): array
    {
        $projectStatusCategory = MasterDataCategory::query()->create([
            'key' => 'project-status',
            'name' => 'Project status',
            'is_active' => true,
        ]);
        $categoryStatusCategory = MasterDataCategory::query()->create([
            'key' => 'category-status',
            'name' => 'Category status',
            'is_active' => true,
        ]);
        $applicationStatusCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial assistance application status',
            'is_active' => true,
        ]);
        $projectStatuses = collect([
            'active' => 'Active',
            'inactive' => 'Inactive',
        ])->mapWithKeys(fn (string $label, string $key) => [
            $key => MasterDataItem::query()->create([
                'master_data_category_id' => $projectStatusCategory->getKey(),
                'key' => $key,
                'value' => $label,
                'label' => $label,
                'is_active' => true,
            ]),
        ]);
        $categoryStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $categoryStatusCategory->getKey(),
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'is_active' => true,
        ]);
        $applicationStatuses = collect([
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
        ])->mapWithKeys(fn (string $label, string $key) => [
            $key => MasterDataItem::query()->create([
                'master_data_category_id' => $applicationStatusCategory->getKey(),
                'key' => $key,
                'value' => $label,
                'label' => $label,
                'is_active' => true,
            ]),
        ]);
        $owner = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Education',
            'description' => 'Education support.',
            'created_by' => $owner->getKey(),
            'status_id' => $categoryStatus->getKey(),
        ]);
        $project = Project::query()->create([
            'category_id' => $category->getKey(),
            'project_code' => 'PC-'.uniqid(),
            'name' => 'Education support',
            'description' => 'A project supporting education.',
            'target_fund_amount' => '5000.00',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addYear()->toDateString(),
            'application_start_date' => today()->subDay()->toDateString(),
            'application_deadline' => today()->addMonth()->toDateString(),
            'status_id' => $projectStatuses['active']->getKey(),
            'donation_availability_id' => $projectStatuses['active']->getKey(),
            'application_availability_id' => $projectStatuses['active']->getKey(),
            'created_by' => $owner->getKey(),
        ]);

        FinancialAssistanceApplication::query()->forceCreate([
            'id' => 1,
            'project_id' => $project->getKey(),
            'user_id' => $owner->getKey(),
            'status_id' => $applicationStatuses['rejected']->getKey(),
            'requested_amount' => '0.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => 'Test address',
            'family_member_count' => 1,
            'reason' => 'Excluded historical test record.',
        ]);

        return [
            $project,
            [...$projectStatuses->all(), ...$applicationStatuses->all()],
        ];
    }

    private function fundProject(Project $project, string $amount): Donation
    {
        $paymentStatusCategory = MasterDataCategory::query()->create([
            'key' => 'payment-status',
            'name' => 'Payment status',
            'is_active' => true,
        ]);
        $receivedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $paymentStatusCategory->getKey(),
            'key' => 'received',
            'value' => 'Received',
            'label' => 'Received',
            'is_active' => true,
        ]);
        $donor = User::factory()->create();
        $donation = Donation::query()->forceCreate([
            'id' => 2,
            'user_id' => $donor->getKey(),
            'project_id' => $project->getKey(),
            'amount' => $amount,
            'status_id' => $receivedStatus->getKey(),
            'donated_at' => now(),
        ]);
        DonationPayment::query()->create([
            'donation_id' => $donation->getKey(),
            'amount' => $amount,
            'method' => 'kpay',
            'status_id' => $receivedStatus->getKey(),
            'verified_at' => now(),
        ]);

        return $donation;
    }

    private function makeApplication(
        Project $project,
        MasterDataItem $status,
        string $requestedAmount,
        ?string $approvedAmount = null
    ): FinancialAssistanceApplication {
        return FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $status->getKey(),
            ...$this->applicationData(),
            'requested_amount' => $requestedAmount,
            'approved_amount' => $approvedAmount,
        ]);
    }

    private function userWithPermission(string $permissionName): User
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => $permissionName,
            'guard_name' => 'web',
        ]);
        $role = Role::query()->firstOrCreate([
            'name' => 'workflow-'.$permissionName,
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function applicationData(): array
    {
        return [
            'requested_amount' => '500.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '123 Example Street, Sample City',
            'family_member_count' => 3,
            'reason' => 'We need support to cover essential education costs.',
        ];
    }

    private function confirmations(): array
    {
        return [
            'activities_finished' => true,
            'financial_records_checked' => true,
            'confirm_completion' => true,
        ];
    }
}
