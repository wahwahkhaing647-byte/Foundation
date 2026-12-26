<?php

namespace Tests\Feature;

use App\Contracts\ActivityLogInterface;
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
use App\Services\ActivityLogService;
use App\Services\AssistanceDisbursementService;
use App\Services\FinancialAssistanceApplicationService;
use App\Services\ProjectFundTotals;
use App\Traits\HasMedia;
use Database\Seeders\MessageSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class FinancialAssistanceApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_application_has_at_most_one_assistance_disbursement(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $statuses['pending']->getKey(),
            ...$this->validApplication(),
        ]);

        $application->disbursement()->create(['payment_method' => 'collection']);

        $this->expectException(QueryException::class);
        $application->disbursement()->create(['payment_method' => 'transfer']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MessageSeeder::class);
    }

    public function test_application_form_shows_and_highlights_the_field_that_failed_validation(): void
    {
        [$project] = $this->projectFixture();
        $this->fundProject($project, User::factory()->create(), '5000.00');
        $user = $this->userWithPermission('submit assistance applications');
        $formUrl = route('financial-assistance-applications.create', $project);
        $applicationData = $this->validApplication();
        unset($applicationData['contact_phone']);

        $this->actingAs($user)
            ->from($formUrl)
            ->post(route('financial-assistance-applications.store', $project), $applicationData)
            ->assertRedirect($formUrl)
            ->assertSessionHasErrors('contact_phone');

        $this->get($formUrl)
            ->assertOk()
            ->assertSee('Please review the following:')
            ->assertSee('The contact phone field is required.')
            ->assertSee('border-rose-400 focus:border-rose-600 focus:ring-rose-900/10', false)
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_reached_donation_target_does_not_close_assistance_applications(): void
    {
        [$project] = $this->projectFixture();
        $this->fundProject($project, User::factory()->create(), '5000.00');
        $this->assertTrue(app(ProjectFundTotals::class)->targetReached($project));

        $applicant = $this->userWithPermission('submit assistance applications');
        $this->actingAs($applicant)
            ->post(route('financial-assistance-applications.store', $project), $this->validApplication())
            ->assertRedirect()
            ->assertSessionHas('success', 'Created successfully')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('financial_assistance_applications', [
            'project_id' => $project->getKey(),
            'user_id' => $applicant->getKey(),
        ]);
    }

    public function test_project_application_is_separate_from_role_requests_and_stores_private_media(): void
    {
        Storage::fake('private');
        $this->assertFalse(Schema::hasTable('documents'));
        [$project, $statuses] = $this->projectFixture();
        $this->fundProject($project, User::factory()->create(), '5000.00');
        $user = $this->userWithPermission('submit assistance applications');

        $this->get(route('financial-assistance-applications.create', $project))
            ->assertRedirect(route('login'));

        $this->actingAs($user)
            ->get(route('financial-assistance-applications.create', $project))
            ->assertOk()
            ->assertSee('Request financial assistance')
            ->assertSee($project->name)
            ->assertSee('household')
            ->assertSee('MMK');

        $this->actingAs($user)
            ->post(route('financial-assistance-applications.store', $project), [
                ...$this->validApplication(),
                'supporting_documents' => [
                    UploadedFile::fake()->create('proof.pdf', 200, 'application/pdf'),
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Created successfully')
            ->assertSessionHasNoErrors();

        $application = FinancialAssistanceApplication::query()
            ->with('media')
            ->firstOrFail();

        $this->assertSame($project->id, $application->project_id);
        $this->assertSame($user->id, $application->user_id);
        $this->assertSame($statuses['pending']->id, $application->status_id);
        $this->assertSame(3, $application->family_member_count);
        $this->assertSame(1, $application->media->count());
        $media = $application->media->firstOrFail();
        Storage::disk('private')->assertExists($media->url);
        $this->assertDatabaseCount('role_request_applications', 0);

        $this->actingAs($user)
            ->get(route('financial-assistance-applications.show', $application))
            ->assertOk()
            ->assertSee('Created successfully')
            ->assertSee('MMK 1,250.00');

        $this->actingAs($user)
            ->get(route('financial-assistance-applications.documents.download', [
                'application' => $application,
                'document' => $media,
            ]))
            ->assertOk();

        $otherUser = $this->userWithPermission('submit assistance applications');
        $this->actingAs($otherUser)
            ->get(route('financial-assistance-applications.documents.download', [
                'application' => $application,
                'document' => $media,
            ]))
            ->assertForbidden();

        $this->actingAs($user)
            ->from(route('financial-assistance-applications.create', $project))
            ->post(route('financial-assistance-applications.store', $project), $this->validApplication())
            ->assertSessionHasErrors('project');
        $this->assertDatabaseCount('financial_assistance_applications', 1);

        $this->actingAs($otherUser)
            ->post(route('financial-assistance-applications.store', $project), [
                ...$this->validApplication(),
                'requested_amount' => '2250.00',
            ])
            ->assertRedirect();
        $this->assertDatabaseCount('financial_assistance_applications', 2);
        $this->assertDatabaseHas('financial_assistance_applications', [
            'project_id' => $project->id,
            'user_id' => $otherUser->id,
            'status_id' => $statuses['pending']->id,
        ]);

        $this->actingAs($user)
            ->get(route('financial-assistance-applications.index'))
            ->assertOk()
            ->assertSee('MMK 1,250.00')
            ->assertDontSee('MMK 2,250.00');

        $this->actingAs($otherUser)
            ->get(route('financial-assistance-applications.index'))
            ->assertOk()
            ->assertSee('MMK 2,250.00')
            ->assertDontSee('MMK 1,250.00');
    }

    public function test_only_rejected_applications_allow_a_new_application_for_the_same_project(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $this->fundProject($project, User::factory()->create(), '5000.00');

        foreach (['pending', 'approved', 'rejected'] as $status) {
            $applicant = $this->userWithPermission('submit assistance applications');
            FinancialAssistanceApplication::query()->create([
                'project_id' => $project->getKey(),
                'user_id' => $applicant->getKey(),
                'status_id' => $statuses[$status]->getKey(),
                ...$this->validApplication(),
                'approved_amount' => $status === 'approved' ? '1000.00' : null,
            ]);

            $response = $this->actingAs($applicant)
                ->from(route('financial-assistance-applications.create', $project))
                ->post(route('financial-assistance-applications.store', $project), $this->validApplication());

            if ($status === 'rejected') {
                $response->assertRedirect();
                $response->assertSessionHasNoErrors();
            } else {
                $response->assertSessionHasErrors('project');
            }
        }

        $this->assertDatabaseCount('financial_assistance_applications', 4);
    }

    public function test_personal_history_loads_project_and_status_without_n_plus_one_queries(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $applicant = $this->userWithPermission('submit assistance applications');

        foreach (['pending', 'approved', 'rejected'] as $status) {
            FinancialAssistanceApplication::query()->create([
                'project_id' => $project->getKey(),
                'user_id' => $applicant->getKey(),
                'status_id' => $statuses[$status]->getKey(),
                ...$this->validApplication(),
            ]);
        }

        $applicationQueries = 0;
        $projectQueries = 0;
        $statusQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$applicationQueries, &$projectQueries, &$statusQueries): void {
            $sql = strtolower(str_replace(['"', '`'], '', $query->sql));

            if (str_contains($sql, 'from financial_assistance_applications') && str_contains($sql, 'user_id')) {
                $applicationQueries++;
            }

            if (str_contains($sql, 'from projects where projects.id in')) {
                $projectQueries++;
            }

            if (str_contains($sql, 'from master_data_items where master_data_items.id in')) {
                $statusQueries++;
            }
        });

        $this->actingAs($applicant)
            ->get(route('financial-assistance-applications.index'))
            ->assertOk()
            ->assertSee($project->name)
            ->assertSee('Pending')
            ->assertSee('Approved')
            ->assertSee('Rejected')
            ->assertViewHas('applications', function ($applications): bool {
                return $applications->count() === 3
                    && $applications->getCollection()->every(
                        static fn (FinancialAssistanceApplication $application): bool => $application->relationLoaded('project')
                            && $application->relationLoaded('status')
                    );
            });

        $this->assertSame(2, $applicationQueries, 'The paginator should issue only its count and records queries.');
        $this->assertSame(1, $projectQueries, 'Projects should be loaded in one eager-load query.');
        $this->assertSame(1, $statusQueries, 'Statuses should be loaded in one eager-load query.');
    }

    public function test_existing_media_cleanup_preserves_a_file_referenced_by_another_record(): void
    {
        Storage::fake('private');
        $path = 'uploads/shared-supporting-document.pdf';
        Storage::disk('private')->put($path, 'shared file');
        $owner = User::factory()->create();
        $owner->media()->create([
            'url' => $path,
            'original_filename' => 'shared-supporting-document.pdf',
            'mime_type' => 'application/pdf',
            'size' => 11,
            'uploaded_at' => now(),
        ]);
        $cleanup = new class
        {
            use HasMedia;

            public function removeUnreferencedFiles(array $paths): void
            {
                $this->deleteUnreferencedMediaFiles($paths);
            }
        };

        $cleanup->removeUnreferencedFiles([$path]);

        Storage::disk('private')->assertExists($path);
    }

    public function test_assistance_submission_notifies_only_authorized_reviewers_without_applicant_details(): void
    {
        [$project] = $this->projectFixture();
        $this->fundProject($project, User::factory()->create(), '5000.00');
        $applicant = $this->userWithPermission('submit assistance applications');
        $reviewer = $this->userWithPermission('review assistance applications');

        $this->actingAs($applicant)
            ->post(route('financial-assistance-applications.store', $project), [
                ...$this->validApplication(),
                'reason' => 'Sensitive applicant circumstances.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $notification = $reviewer->notifications()->firstOrFail();
        $this->assertSame('assistance_application.submitted', $notification->data['event']);
        $this->assertSame(
            route('role.financial-assistance-applications.review', [
                'roleSlug' => 'test-review-assistance-applications',
                'status' => 'pending',
            ]),
            $notification->data['action_url']
        );
        $this->assertStringNotContainsString($applicant->email, json_encode($notification->data));
        $this->assertStringNotContainsString(
            'Sensitive applicant circumstances.',
            json_encode($notification->data)
        );
    }

    public function test_applicants_can_only_view_their_own_application_and_authorized_reviewers_can_review_it(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $applicant = $this->userWithPermission('submit assistance applications');
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->id,
            'user_id' => $applicant->id,
            'status_id' => $statuses['pending']->id,
            ...$this->validApplication(),
        ]);
        $this->fundProject($project, $applicant, '1250.00');
        $otherUser = $this->userWithPermission('submit assistance applications');

        $this->actingAs($applicant)
            ->get(route('financial-assistance-applications.show', $application))
            ->assertOk()
            ->assertSee('Your request')
            ->assertSee('Submission details')
            ->assertSee($application->home_address);

        $this->actingAs($otherUser)
            ->get(route('financial-assistance-applications.show', $application))
            ->assertForbidden();

        $reviewer = $this->userWithPermission('review assistance applications');
        $this->actingAs($reviewer)
            ->get(route('financial-assistance-applications.review'))
            ->assertOk()
            ->assertSee($application->id)
            ->assertSee($applicant->email);

        $this->actingAs($reviewer)
            ->patch(route('financial-assistance-applications.approve', $application), [
                'review_note' => 'Approved after reviewing the request.',
                'approved_amount' => '1000.00',
            ])
            ->assertRedirect(route('financial-assistance-applications.review.show', [
                'id' => $application->getKey(),
            ]));

        $this->assertDatabaseHas('financial_assistance_applications', [
            'id' => $application->id,
            'status_id' => $statuses['approved']->id,
            'approved_amount' => '1000.00',
            'reviewed_by' => $reviewer->id,
            'review_note' => 'Approved after reviewing the request.',
        ]);
        $approvalNotification = $applicant->notifications()->firstOrFail();
        $this->assertSame('Financial assistance application approved', $approvalNotification->data['title']);
        $this->assertStringContainsString(
            'approved',
            strtolower($approvalNotification->data['message'])
        );
        $this->assertSame('assistance_application.approved', $approvalNotification->data['event']);
        $this->assertStringNotContainsString(
            'Approved after reviewing the request.',
            json_encode($approvalNotification->data)
        );
        $this->assertSame(
            route('financial-assistance-applications.show', ['id' => $application->id]),
            $approvalNotification->data['action_url']
        );

        $this->actingAs($applicant)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Financial assistance application approved')
            ->assertDontSee('Approved after reviewing the request.');

        $secondApplicant = $this->userWithPermission('submit assistance applications');
        $secondApplication = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->id,
            'user_id' => $secondApplicant->id,
            'status_id' => $statuses['pending']->id,
            ...$this->validApplication(),
        ]);
        $this->actingAs($reviewer)
            ->patch(route('financial-assistance-applications.reject', $secondApplication), [
                'review_note' => 'The submitted information is incomplete.',
            ])
            ->assertRedirect(route('financial-assistance-applications.show', $secondApplication));
        $this->assertDatabaseHas('financial_assistance_applications', [
            'id' => $secondApplication->id,
            'status_id' => $statuses['rejected']->id,
            'reviewed_by' => $reviewer->id,
        ]);
        $rejectionNotification = $secondApplicant->notifications()->firstOrFail();
        $this->assertSame('Financial assistance application rejected', $rejectionNotification->data['title']);
        $this->assertStringContainsString(
            'rejected',
            strtolower($rejectionNotification->data['message'])
        );
        $this->assertSame('assistance_application.rejected', $rejectionNotification->data['event']);
        $this->assertStringNotContainsString(
            'The submitted information is incomplete.',
            json_encode($rejectionNotification->data)
        );

        $this->actingAs($reviewer)
            ->patch(route('financial-assistance-applications.reject', $application), [
                'review_note' => 'A second review is not allowed.',
            ])
            ->assertSessionHasErrors('application');

        $this->actingAs($applicant)
            ->get(route('financial-assistance-applications.edit', $application))
            ->assertForbidden();
    }

    public function test_view_assistance_permission_can_read_applications_without_review_actions(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $applicant = $this->userWithPermission('submit assistance applications');
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => $applicant->getKey(),
            'status_id' => $statuses['pending']->getKey(),
            ...$this->validApplication(),
        ]);
        $viewer = $this->userWithPermission('view assistance applications');

        $this->actingAs($viewer)
            ->get(route('role.financial-assistance-applications.review', [
                'roleSlug' => 'test-view-assistance-applications',
            ]))
            ->assertOk()
            ->assertSee((string) $application->getKey())
            ->assertDontSee('Export CSV');

        $this->get(route('role.financial-assistance-applications.review.show', [
            'roleSlug' => 'test-view-assistance-applications',
            'id' => $application->getKey(),
        ]))
            ->assertOk()
            ->assertSee($application->home_address)
            ->assertDontSee('Review decision');

        $this->patch(route('role.financial-assistance-applications.approve', [
            'roleSlug' => 'test-view-assistance-applications',
            'application' => $application,
        ]), [
            'approved_amount' => '1000.00',
            'review_note' => 'Approved.',
        ])->assertForbidden();
    }

    public function test_assistance_review_decisions_render_in_two_columns(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $applicant = $this->userWithPermission('submit assistance applications');
        $reviewer = $this->userWithPermission('review assistance applications');
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->id,
            'user_id' => $applicant->id,
            'status_id' => $statuses['pending']->id,
            ...$this->validApplication(),
        ]);

        $this->actingAs($reviewer)
            ->get(route('financial-assistance-applications.review.show', ['id' => $application->id]))
            ->assertOk()
            ->assertSee('Approve application')
            ->assertSee('Reject application')
            ->assertSee('md:grid-cols-2', false);
    }

    public function test_successful_assistance_reviews_and_disbursements_are_logged_without_sensitive_notes(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $reviewer = $this->userWithPermission('review assistance applications');
        $reviewer->roles()->firstOrFail()->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'manage disbursements',
            'guard_name' => 'web',
        ]));
        $this->actingAs($reviewer);
        $this->assertTrue($reviewer->can('review assistance applications'));
        $this->assertTrue($reviewer->can('manage disbursements'));
        $approvedApplicant = User::factory()->create();

        $approvedApplication = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->id,
            'user_id' => $approvedApplicant->id,
            'status_id' => $statuses['pending']->id,
            ...$this->validApplication(),
        ]);
        $service = app(FinancialAssistanceApplicationService::class);
        $approvedApplication = $service->approve(
            $approvedApplication->id,
            $reviewer,
            'Sensitive review note.',
            0
        );

        $approvedApplication->update([
            'contact_phone' => '+1 555 0100',
        ]);
        $approvedApplication->disbursement()->create([
            'payment_method' => 'collection',
        ]);
        app(AssistanceDisbursementService::class)->markPaid($approvedApplication, $reviewer);
        $disbursementNotification = $approvedApplicant->notifications()
            ->where('data->title', 'Financial assistance payment sent')
            ->firstOrFail();
        $this->assertSame(
            'assistance_disbursement.recorded',
            $disbursementNotification->data['event']
        );
        $this->assertStringNotContainsString(
            '+1 555 0100',
            json_encode($disbursementNotification->data)
        );
        $this->assertSame(2, $approvedApplicant->notifications()->count());
        $this->assertSame(
            1,
            $approvedApplicant->notifications()
                ->where('data->title', 'Financial assistance application approved')
                ->count()
        );
        $this->assertSame(
            1,
            $approvedApplicant->notifications()
                ->where('data->title', 'Financial assistance payment sent')
                ->count()
        );

        $rejectedApplicant = User::factory()->create();
        $rejectedApplication = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->id,
            'user_id' => $rejectedApplicant->id,
            'status_id' => $statuses['pending']->id,
            ...$this->validApplication(),
        ]);
        $service->reject($rejectedApplication->id, $reviewer, 'Another sensitive note.');
        $this->assertSame(1, $rejectedApplicant->notifications()->count());
        $this->assertSame(
            1,
            $rejectedApplicant->notifications()
                ->where('data->title', 'Financial assistance application rejected')
                ->count()
        );

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $reviewer->getKey(),
            'action' => 'Approved',
            'module' => 'Financial Assistance',
            'subject_type' => $approvedApplication->getMorphClass(),
            'subject_id' => $approvedApplication->getKey(),
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $reviewer->getKey(),
            'action' => 'Marked as Paid',
            'module' => 'Assistance Disbursement',
            'subject_type' => $approvedApplication->getMorphClass(),
            'subject_id' => $approvedApplication->getKey(),
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $reviewer->getKey(),
            'action' => 'Rejected',
            'module' => 'Financial Assistance',
            'subject_type' => $rejectedApplication->getMorphClass(),
            'subject_id' => $rejectedApplication->getKey(),
        ]);

        $activityData = DB::table('activity_logs')
            ->get(['description', 'properties'])
            ->toJson();
        $this->assertStringNotContainsString('Sensitive review note.', $activityData);
        $this->assertStringNotContainsString('Another sensitive note.', $activityData);
        $this->assertStringNotContainsString('123 Example Street', $activityData);
        $this->assertStringNotContainsString('+1 555 0100', $activityData);
    }

    public function test_assistance_operation_rolls_back_when_activity_logging_fails(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $reviewer = $this->userWithPermission('review assistance applications');
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->id,
            'user_id' => User::factory()->create()->id,
            'status_id' => $statuses['pending']->id,
            ...$this->validApplication(),
        ]);
        $activityLogs = \Mockery::mock(ActivityLogInterface::class);
        $activityLogs->shouldReceive('append')
            ->once()
            ->andThrow(new RuntimeException('Activity log write failed.'));
        $this->app->instance(ActivityLogInterface::class, $activityLogs);
        $this->app->forgetInstance(ActivityLogService::class);
        $this->actingAs($reviewer);

        try {
            app(FinancialAssistanceApplicationService::class)->approve(
                $application->id,
                $reviewer,
                null,
                0
            );
            $this->fail('The failed activity log write should abort approval.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Activity log write failed.', $exception->getMessage());
        }

        $this->assertSame($statuses['pending']->id, $application->fresh()->status_id);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_only_the_owner_can_edit_a_pending_application_and_guests_cannot_access_it(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $applicant = $this->userWithPermission('submit assistance applications');
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->id,
            'user_id' => $applicant->id,
            'status_id' => $statuses['pending']->id,
            ...$this->validApplication(),
        ]);
        $otherUser = $this->userWithPermission('submit assistance applications');

        $this->get(route('financial-assistance-applications.edit', $application))
            ->assertRedirect(route('login'));

        $this->actingAs($otherUser)
            ->get(route('financial-assistance-applications.edit', $application))
            ->assertForbidden();

        $updated = [
            ...$this->validApplication(),
            'requested_amount' => '1750.00',
        ];
        $this->actingAs($applicant)
            ->get(route('financial-assistance-applications.edit', $application))
            ->assertOk()
            ->assertSee('1250.00');

        $this->put(route('financial-assistance-applications.update', $application), $updated)
            ->assertRedirect(route('financial-assistance-applications.show', $application))
            ->assertSessionHas('success', 'Updated successfully');

        $this->get(route('financial-assistance-applications.show', $application))
            ->assertOk()
            ->assertSee('Updated successfully');
        $this->assertDatabaseHas('financial_assistance_applications', [
            'id' => $application->id,
            'requested_amount' => '1750.00',
        ]);
    }

    public function test_staff_role_history_pages_show_only_the_signed_in_users_records(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $staffRole = Role::query()->create([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $staffRole->givePermissionTo([
            Permission::query()->create(['name' => 'view funds', 'guard_name' => 'web']),
            Permission::query()->create(['name' => 'view payments', 'guard_name' => 'web']),
            Permission::query()->create([
                'name' => 'view own assistance applications',
                'guard_name' => 'web',
            ]),
        ]);
        $staff = User::factory()->create();
        $staff->assignRole($staffRole);
        $otherUser = User::factory()->create();

        Donation::query()->create([
            'user_id' => $staff->id,
            'project_id' => $project->id,
            'donation_code' => 'DON-STAFF-HISTORY',
            'amount' => '500.00',
            'status_id' => $statuses['pending']->id,
            'donated_at' => now(),
        ]);
        Donation::query()->create([
            'user_id' => $otherUser->id,
            'project_id' => $project->id,
            'donation_code' => 'DON-OTHER-HISTORY',
            'amount' => '750.00',
            'status_id' => $statuses['pending']->id,
            'donated_at' => now(),
        ]);

        $this->actingAs($staff)
            ->get(route('role.my-donations', ['roleSlug' => 'fund-manager']))
            ->assertForbidden();

        FinancialAssistanceApplication::query()->create([
            'project_id' => $project->id,
            'user_id' => $staff->id,
            'status_id' => $statuses['pending']->id,
            ...$this->validApplication(),
        ]);
        FinancialAssistanceApplication::query()->create([
            'project_id' => $project->id,
            'user_id' => $otherUser->id,
            'status_id' => $statuses['pending']->id,
            ...$this->validApplication(),
            'requested_amount' => '2250.00',
        ]);

        $this->get(route('role.my-assistance-applications', ['roleSlug' => 'fund-manager']))
            ->assertForbidden();
    }

    public function test_closed_project_cannot_accept_an_assistance_application(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $user = $this->userWithPermission('submit assistance applications');
        $project->update([
            'application_deadline' => today()->subDay()->toDateString(),
        ]);

        $this->actingAs($user)
            ->get(route('financial-assistance-applications.create', $project))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('financial-assistance-applications.store', $project), $this->validApplication())
            ->assertSessionHasErrors('project');

        $this->assertDatabaseCount('financial_assistance_applications', 0);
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
                'master_data_category_id' => $projectStatusCategory->id,
                'key' => $key,
                'value' => $label,
                'label' => $label,
                'is_active' => true,
            ]),
        ]);
        $categoryStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $categoryStatusCategory->id,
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
                'master_data_category_id' => $applicationStatusCategory->id,
                'key' => $key,
                'value' => $label,
                'label' => $label,
                'is_active' => true,
            ]),
        ]);

        $owner = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Education',
            'description' => 'Education assistance.',
            'created_by' => $owner->id,
            'status_id' => $categoryStatus->id,
        ]);
        $project = Project::query()->create([
            'category_id' => $category->id,
            'project_code' => 'FA-'.uniqid(),
            'name' => 'Education support',
            'description' => 'A project supporting education.',
            'target_fund_amount' => '5000.00',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addYear()->toDateString(),
            'application_start_date' => today()->subDay()->toDateString(),
            'application_deadline' => today()->addMonth()->toDateString(),
            'status_id' => $projectStatuses['active']->id,
            'donation_availability_id' => $projectStatuses['active']->id,
            'application_availability_id' => $projectStatuses['active']->id,
            'created_by' => $owner->id,
        ]);

        return [
            $project,
            [
                ...$projectStatuses->all(),
                ...$applicationStatuses->all(),
            ],
        ];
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

    private function fundProject(Project $project, User $donor, string $amount): void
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
    }

    private function validApplication(): array
    {
        return [
            'requested_amount' => '1250.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '123 Example Street, Sample City',
            'family_member_count' => 3,
            'reason' => 'We need support to cover essential education costs.',
        ];
    }
}
