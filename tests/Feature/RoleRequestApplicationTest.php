<?php

namespace Tests\Feature;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RoleRequestApplication;
use App\Models\User;
use Database\Seeders\MessageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleRequestApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_application_success_message_is_rendered_once(): void
    {
        $this->seed(MessageSeeder::class);

        [$userRole] = $this->roleApplicationFixtures();
        $user = User::factory()->create();
        $user->assignRole($userRole);

        $this->actingAs($user)
            ->post(route('role-applications.store'), [
                'role' => 'fund-manager',
                'request_reason' => 'I have experience supporting community programs.',
            ])
            ->assertRedirect(route('role-applications.index'));

        $response = $this->get(route('role-applications.index'))->assertOk();

        $this->assertSame(
            1,
            substr_count($response->getContent(), 'Created successfully')
        );
    }

    public function test_role_application_saves_background_and_optional_private_media(): void
    {
        Storage::fake('private');
        $this->seed(MessageSeeder::class);

        [$userRole, $fundManagerRole, $statuses] = $this->roleApplicationFixtures();

        $user = User::factory()->create();
        $user->assignRole($userRole);

        $this->actingAs($user)
            ->post(route('role-applications.store'), [
                'role' => 'fund-manager',
                'request_reason' => 'I have experience supporting community programs.',
                'organization_name' => 'Community Foundation',
                'job_title' => 'Program Coordinator',
                'years_of_experience' => 4,
                'education' => 'Bachelor degree in social work',
                'experience_summary' => 'Managed community support projects and volunteers.',
                'documents' => [
                    UploadedFile::fake()->create('resume.pdf', 500, 'application/pdf'),
                    UploadedFile::fake()->create('portfolio.png', 500, 'image/png'),
                ],
            ])
            ->assertRedirect(route('role-applications.index'))
            ->assertSessionHas('success', 'Created successfully');

        $application = RoleRequestApplication::query()
            ->with(['detail', 'media'])
            ->firstOrFail();

        $this->actingAs($user)
            ->from(route('role-applications.create'))
            ->post(route('role-applications.store'), [
                'role' => 'fund-manager',
                'request_reason' => 'I have experience supporting community programs.',
            ])
            ->assertRedirect(route('role-applications.create'))
            ->assertSessionHasErrors('application');

        $this->actingAs($user)
            ->get(route('role-applications.create'))
            ->assertOk()
            ->assertSee('You already have a pending role application.')
            ->assertSee('step: 4', false);

        $this->assertDatabaseCount('role_request_applications', 1);
        $this->assertSame($statuses['pending']->id, $application->status_id);
        $this->assertSame('Community Foundation', $application->detail->organization_name);
        $this->assertSame('Program Coordinator', $application->detail->job_title);
        $this->assertSame(4, $application->detail->years_of_experience);
        $this->assertSame('Bachelor degree in social work', $application->detail->education);
        $this->assertSame('Managed community support projects and volunteers.', $application->detail->experience_summary);

        $secondApplicant = User::factory()->create();
        $secondApplicant->assignRole($userRole);
        RoleRequestApplication::query()->create([
            'user_id' => $secondApplicant->getKey(),
            'requested_role_id' => $fundManagerRole->getKey(),
            'status_id' => $statuses['pending']->getKey(),
            'request_reason' => 'Another applicant private reason.',
        ]);

        $media = $application->media->firstOrFail();
        $this->assertSame(2, $application->media->count());
        $this->assertSame('resume.pdf', $media->original_filename);
        Storage::disk('private')->assertExists($media->url);

        $this->get(route('role-applications.documents.download', [
            'roleRequestApplication' => $application,
            'document' => $media,
        ]))->assertOk();

        $documentViewer = User::factory()->create();
        $documentViewer->assignRole($userRole);
        $this->actingAs($documentViewer)
            ->get(route('role-applications.documents.download', [
                'roleRequestApplication' => $application,
                'document' => $media,
            ]))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('role-applications.index'))
            ->assertOk()
            ->assertSee('Community Foundation')
            ->assertSee('resume.pdf')
            ->assertSee('Program Coordinator')
            ->assertSee('I have experience supporting community programs.')
            ->assertSee('portfolio.png')
            ->assertSee(route('role-applications.documents.download', [
                'roleRequestApplication' => $application,
                'document' => $media,
            ]), false)
            ->assertDontSee('Another applicant private reason.');

        $this->actingAs($secondApplicant)
            ->get(route('role-applications.index'))
            ->assertOk()
            ->assertSee('Another applicant private reason.')
            ->assertDontSee('I have experience supporting community programs.');
    }

    public function test_review_actions_require_permission_and_validate_review_notes(): void
    {
        $this->seed(MessageSeeder::class);

        [$userRole, $fundManagerRole, $statuses] = $this->roleApplicationFixtures();

        $applicant = User::factory()->create();
        $applicant->assignRole($userRole);
        $application = RoleRequestApplication::query()->create([
            'user_id' => $applicant->getKey(),
            'requested_role_id' => $fundManagerRole->getKey(),
            'status_id' => $statuses['pending']->getKey(),
            'request_reason' => 'I have experience supporting community programs.',
        ]);

        $this->actingAs($applicant)
            ->patch(route('role.role-applications.approve', [
                'roleSlug' => 'user',
                'roleRequestApplication' => $application,
            ]))
            ->assertForbidden();

        $reviewerRole = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $reviewPermissions = collect([
            ['name' => 'manage system permissions', 'guard_name' => 'web'],
            ['name' => 'review role applications', 'guard_name' => 'web'],
        ])->map(fn (array $permission) => Permission::query()->create($permission));
        $reviewerRole->givePermissionTo($reviewPermissions);
        $reviewer = User::factory()->create();
        $reviewer->assignRole($reviewerRole);

        $this->actingAs($reviewer)
            ->get(route('role.role-applications.review', [
                'roleSlug' => 'super-admin',
            ]))
            ->assertOk()
            ->assertSee($application->id)
            ->assertSee($applicant->email);

        $this->actingAs($reviewer)
            ->patch(route('role.role-applications.reject', [
                'roleSlug' => 'super-admin',
                'roleRequestApplication' => $application,
            ]), [
                'review_note' => 'No.',
            ])
            ->assertSessionHasErrors('review_note');

        $this->actingAs($reviewer)
            ->patch(route('role.role-applications.approve', [
                'roleSlug' => 'super-admin',
                'roleRequestApplication' => $application,
            ]), [
                'review_note' => 'Approved after review.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Updated successfully');

        $this->assertDatabaseHas('role_request_applications', [
            'id' => $application->getKey(),
            'status_id' => $statuses['approved']->getKey(),
            'reviewed_by' => $reviewer->getKey(),
            'review_note' => 'Approved after review.',
        ]);
        $this->assertDatabaseCount('notifications', 1);
        $notification = $applicant->notifications()->firstOrFail();
        $this->assertSame('Fund Manager Application Approved!', $notification->data['title']);
        $this->assertSame(
            'Congratulations! Your Fund Manager role has been approved by the Super Admin. Please log out and log in again to access your Fund Manager Dashboard. Administrator response: Approved after review.',
            $notification->data['message']
        );
        $this->assertSame(route('logout'), $notification->data['action_url']);
        $this->assertSame('POST', $notification->data['action_method']);
        $this->assertTrue($applicant->fresh()->hasRole('fund-manager'));

        $this->actingAs($reviewer)
            ->from(route('role.role-applications.review', ['roleSlug' => 'super-admin']))
            ->patch(route('role.role-applications.approve', [
                'roleSlug' => 'super-admin',
                'roleRequestApplication' => $application,
            ]), [
                'review_note' => 'Approved after review.',
            ])
            ->assertRedirect(route('role.role-applications.review', ['roleSlug' => 'super-admin']))
            ->assertSessionHasErrors('application');
        $this->assertDatabaseCount('notifications', 1);

        $secondApplicant = User::factory()->create();
        $secondApplicant->assignRole($userRole);
        $rejection = RoleRequestApplication::query()->create([
            'user_id' => $secondApplicant->getKey(),
            'requested_role_id' => $fundManagerRole->getKey(),
            'status_id' => $statuses['pending']->getKey(),
            'request_reason' => 'I have experience managing a community program.',
        ]);

        $this->actingAs($reviewer)
            ->patch(route('role.role-applications.reject', [
                'roleSlug' => 'super-admin',
                'roleRequestApplication' => $rejection,
            ]), [
                'review_note' => 'Please provide more relevant experience.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Updated successfully');

        $this->assertDatabaseHas('role_request_applications', [
            'id' => $rejection->getKey(),
            'status_id' => $statuses['rejected']->getKey(),
        ]);
        $rejectionNotification = $secondApplicant->notifications()->firstOrFail();
        $this->assertSame('Role application rejected', $rejectionNotification->data['title']);
        $this->assertStringContainsString(
            'Administrator response: Please provide more relevant experience.',
            $rejectionNotification->data['message']
        );
        $this->assertSame(route('role-applications.index'), $rejectionNotification->data['action_url']);
    }

    public function test_super_admin_review_page_keeps_pending_approved_and_rejected_applications(): void
    {
        [$userRole, $fundManagerRole, $statuses] = $this->roleApplicationFixtures();

        $reviewerRole = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $reviewerRole->givePermissionTo(collect([
            'manage system permissions',
            'review role applications',
        ])->map(fn (string $name) => Permission::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ])));
        $reviewer = User::factory()->create();
        $reviewer->assignRole($reviewerRole);

        $applications = collect(['pending', 'approved', 'rejected'])
            ->map(function (string $status) use ($userRole, $fundManagerRole, $statuses, $reviewer): RoleRequestApplication {
                $applicant = User::factory()->create();
                $applicant->assignRole($userRole);

                return RoleRequestApplication::query()->create([
                    'user_id' => $applicant->getKey(),
                    'requested_role_id' => $fundManagerRole->getKey(),
                    'status_id' => $statuses[$status]->getKey(),
                    'request_reason' => "Request for {$status} review history.",
                    'reviewed_by' => $status === 'pending' ? null : $reviewer->getKey(),
                    'reviewed_at' => $status === 'pending' ? null : now(),
                    'review_note' => $status === 'pending' ? null : "Decision: {$status}.",
                ]);
            });

        $this->actingAs($reviewer)
            ->get(route('role.role-applications.review', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Role applications')
            ->assertSee('Pending')
            ->assertSee('Approved')
            ->assertSee('Rejected')
            ->assertSee('Request for approved review history.')
            ->assertSee('Request for rejected review history.');

        $approvedResponse = $this->get(route('role.role-applications.review', [
            'roleSlug' => 'super-admin',
            'view' => $applications[1]->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Review outcome')
            ->assertSee('This application was approved.')
            ->assertSee('Decision: approved.')
            ->assertDontSee('Approve application')
            ->assertDontSee('Reject application');
        $this->assertSame(
            1,
            substr_count($approvedResponse->getContent(), 'Request for approved review history.')
        );

        $this->get(route('role.role-applications.review', [
            'roleSlug' => 'super-admin',
            'view' => $applications[0]->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Approve application')
            ->assertSee('Reject application');
    }

    public function test_assistance_admin_role_request_can_be_approved_or_rejected_and_approved_user_reaches_dashboard(): void
    {
        $this->seed(MessageSeeder::class);

        [$userRole, , $statuses] = $this->roleApplicationFixtures();
        $assistanceAdminRole = Role::query()->create([
            'name' => 'assistance-admin',
            'guard_name' => 'web',
        ]);
        $assistanceAdminRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'review assistance applications',
            'guard_name' => 'web',
        ]));

        $reviewerRole = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $reviewerRole->givePermissionTo(collect([
            'manage system permissions',
            'review role applications',
        ])->map(fn (string $name) => Permission::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ])));
        $reviewer = User::factory()->create();
        $reviewer->assignRole($reviewerRole);

        $applicant = User::factory()->create();
        $applicant->assignRole($userRole);

        $this->actingAs($applicant)
            ->post(route('role-applications.store'), [
                'role' => 'assistance-admin',
                'request_reason' => 'I have experience managing assistance programs.',
            ])
            ->assertRedirect(route('role-applications.index'));

        $application = RoleRequestApplication::query()->firstOrFail();

        $this->actingAs($reviewer)
            ->patch(route('role.role-applications.approve', [
                'roleSlug' => 'super-admin',
                'roleRequestApplication' => $application,
            ]), [
                'review_note' => 'Approved after review.',
            ])
            ->assertRedirect();

        $this->assertTrue($applicant->fresh()->hasRole('assistance-admin'));
        $this->assertDatabaseCount('notifications', 1);
        $notification = $applicant->notifications()->firstOrFail();
        $this->assertSame('Assistance Admin Application Approved!', $notification->data['title']);
        $this->assertSame(
            'Congratulations! Your Assistance Admin role has been approved by the Super Admin. Please log out and log in again to access your Assistance Admin Dashboard. Administrator response: Approved after review.',
            $notification->data['message']
        );
        $this->assertSame(
            route('logout'),
            $notification->data['action_url']
        );
        $this->assertSame('POST', $notification->data['action_method']);
        $this->assertDatabaseHas('role_request_applications', [
            'id' => $application->getKey(),
            'status_id' => $statuses['approved']->getKey(),
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $reviewer->getKey(),
            'action' => 'Approved',
            'module' => 'Role Application',
            'subject_type' => $application->getMorphClass(),
            'subject_id' => $application->getKey(),
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $reviewer->getKey(),
            'action' => 'Role Assigned',
            'module' => 'User Management',
            'subject_type' => $applicant->getMorphClass(),
            'subject_id' => $applicant->getKey(),
        ]);

        $this->actingAs($applicant->fresh())
            ->get(route('home'))
            ->assertRedirect(route('role.dashboard', ['roleSlug' => 'assistance-admin']));

        $this->get(route('role.dashboard', ['roleSlug' => 'assistance-admin']))
            ->assertOk()
            ->assertSee('System Overview');

        $rejectedApplicant = User::factory()->create();
        $rejectedApplicant->assignRole($userRole);
        $rejectedApplication = RoleRequestApplication::query()->create([
            'user_id' => $rejectedApplicant->getKey(),
            'requested_role_id' => $assistanceAdminRole->getKey(),
            'status_id' => $statuses['pending']->getKey(),
            'request_reason' => 'I have experience supporting assistance applicants.',
        ]);

        $this->actingAs($reviewer)
            ->patch(route('role.role-applications.reject', [
                'roleSlug' => 'super-admin',
                'roleRequestApplication' => $rejectedApplication,
            ]), [
                'review_note' => 'Please provide additional details.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('role_request_applications', [
            'id' => $rejectedApplication->getKey(),
            'status_id' => $statuses['rejected']->getKey(),
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $reviewer->getKey(),
            'action' => 'Rejected',
            'module' => 'Role Application',
            'subject_type' => $rejectedApplication->getMorphClass(),
            'subject_id' => $rejectedApplication->getKey(),
        ]);
        $this->assertDatabaseCount('notifications', 2);
        $rejectionNotification = $rejectedApplicant->notifications()->firstOrFail();
        $this->assertSame('Role application rejected', $rejectionNotification->data['title']);
        $this->assertStringContainsString(
            'Administrator response: Please provide additional details.',
            $rejectionNotification->data['message']
        );
        $this->assertFalse($rejectedApplicant->fresh()->hasRole('assistance-admin'));
    }

    public function test_backfill_assigns_fund_manager_role_to_previously_approved_applicants(): void
    {
        [, $fundManagerRole, $statuses] = $this->roleApplicationFixtures();
        $approvedApplicant = User::factory()->create();
        $pendingApplicant = User::factory()->create();

        RoleRequestApplication::query()->create([
            'user_id' => $approvedApplicant->getKey(),
            'requested_role_id' => $fundManagerRole->getKey(),
            'status_id' => $statuses['approved']->getKey(),
            'request_reason' => 'Approved before role assignment was introduced.',
        ]);
        RoleRequestApplication::query()->create([
            'user_id' => $pendingApplicant->getKey(),
            'requested_role_id' => $fundManagerRole->getKey(),
            'status_id' => $statuses['pending']->getKey(),
            'request_reason' => 'This application is still under review.',
        ]);

        (require database_path(
            'migrations/2026_12_14_102526_assign_fund_manager_role_to_approved_applicants.php'
        ))->up();

        $this->assertTrue($approvedApplicant->fresh()->hasRole('fund-manager'));
        $this->assertFalse($pendingApplicant->fresh()->hasRole('fund-manager'));
    }

    private function roleApplicationFixtures(): array
    {
        $userRole = Role::query()->create([
            'name' => 'user',
            'guard_name' => 'web',
        ]);
        $fundManagerRole = Role::query()->create([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'status',
            'name' => 'Status',
            'is_active' => true,
        ]);
        $statuses = collect([
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
        ])->mapWithKeys(fn (string $label, string $key) => [
            $key => MasterDataItem::query()->create([
                'master_data_category_id' => $statusCategory->getKey(),
                'key' => $key,
                'value' => $label,
                'label' => $label,
                'is_active' => true,
            ]),
        ]);

        return [$userRole, $fundManagerRole, $statuses];
    }
}
