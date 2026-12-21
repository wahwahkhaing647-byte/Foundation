<?php

namespace Tests\Feature;

use App\Contracts\RoleAssignmentInterface;
use App\Models\ActivityLog;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RoleRequestApplication;
use App\Models\User;
use App\Services\RoleRequestApplicationService;
use Database\Seeders\MessageSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class RoleRequestApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_application_success_message_is_rendered_once(): void
    {
        $this->seed(MessageSeeder::class);

        [$userRole] = $this->roleApplicationFixtures();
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
        $permissionOnlyRole = Role::query()->create([
            'name' => 'role-review-permission-only',
            'guard_name' => 'web',
        ]);
        $permissionOnlyRole->givePermissionTo(Permission::query()
            ->where('name', 'review role applications')
            ->where('guard_name', 'web')
            ->firstOrFail());
        $permissionOnlyReviewer = User::factory()->create();
        $permissionOnlyReviewer->assignRole($permissionOnlyRole);
        $user = User::factory()->create();
        $user->assignRole($userRole);

        $this->actingAs($user)
            ->post(route('role-applications.store'), [
                'role' => 'fund-manager',
                'request_reason' => 'I have experience supporting community programs.',
            ])
            ->assertRedirect(route('role-applications.index'));

        $reviewNotification = $reviewer->notifications()->firstOrFail();
        $this->assertSame(0, $permissionOnlyReviewer->notifications()->count());
        $this->assertSame('role_application.submitted', $reviewNotification->data['event']);
        $this->assertSame(
            route('role.role-applications.review', ['roleSlug' => 'super-admin']),
            $reviewNotification->data['action_url']
        );
        $this->assertStringNotContainsString($user->email, json_encode($reviewNotification->data));
        $this->assertStringNotContainsString(
            'I have experience supporting community programs.',
            json_encode($reviewNotification->data)
        );

        $response = $this->get(route('role-applications.index'))->assertOk();

        $this->assertSame(
            1,
            substr_count($response->getContent(), 'Application Submitted Successfully!')
        );
        $this->assertSame(
            1,
            substr_count($response->getContent(), 'Your role application has been submitted and is waiting for administrator review.')
        );
        $this->assertSame(0, substr_count($response->getContent(), 'Created successfully'));
        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'Role Assigned',
            'module' => 'User Management',
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->getKey(),
        ]);
    }

    public function test_only_configured_staff_roles_are_requestable(): void
    {
        $this->seed(MessageSeeder::class);

        [$userRole] = $this->roleApplicationFixtures();
        $projectCreatorRole = Role::query()->create([
            'name' => 'project creator',
            'guard_name' => 'web',
        ]);
        $protectedRole = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $protectedRole->givePermissionTo(Permission::query()->create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]));

        $user = User::factory()->create();
        $user->assignRole($userRole);

        $this->actingAs($user)
            ->get(route('role-applications.create'))
            ->assertOk()
            ->assertSee('value="fund-manager"', false)
            ->assertSee('value="assistance-admin"', false)
            ->assertDontSee('value="project creator"', false)
            ->assertDontSee('value="super-admin"', false)
            ->assertDontSee('value="user"', false);

        foreach (['super-admin', 'project creator'] as $requestedRole) {
            $this->from(route('role-applications.create'))
                ->post(route('role-applications.store'), [
                    'role' => $requestedRole,
                    'request_reason' => 'I want elevated access.',
                ])
                ->assertRedirect(route('role-applications.create'))
                ->assertSessionHasErrors('role');
        }

        $this->assertDatabaseMissing('role_request_applications', [
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_staff_user_cannot_request_the_default_user_role(): void
    {
        $this->seed(MessageSeeder::class);

        [, $fundManagerRole] = $this->roleApplicationFixtures();
        $staff = User::factory()->create();
        $staff->assignRole($fundManagerRole);

        $this->actingAs($staff)
            ->get(route('role-applications.create'))
            ->assertOk()
            ->assertDontSee('value="user"', false);

        $this->from(route('role-applications.create'))
            ->post(route('role-applications.store'), [
                'role' => 'user',
                'request_reason' => 'I want to return to the User role.',
            ])
            ->assertRedirect(route('role-applications.create'))
            ->assertSessionHasErrors('role');

        $this->assertTrue($staff->fresh()->hasRole($fundManagerRole));
        $this->assertCount(1, $staff->fresh()->roles);
        $this->assertDatabaseMissing('role_request_applications', [
            'user_id' => $staff->getKey(),
        ]);
    }

    public function test_users_with_unconfigured_roles_cannot_access_role_application_pages(): void
    {
        $customRole = Role::query()->create([
            'name' => 'custom-reviewer',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($customRole);

        $this->actingAs($user)
            ->get(route('role-applications.index'))
            ->assertForbidden();

        $this->get(route('role-applications.create'))
            ->assertForbidden();
    }

    public function test_role_application_service_authorizes_reviewers_and_logs_the_actual_reviewer(): void
    {
        [$userRole, $fundManagerRole, $statuses] = $this->roleApplicationFixtures();
        $fundManagerRole->givePermissionTo(Permission::query()->create([
            'name' => 'review assistance applications',
            'guard_name' => 'web',
        ]));
        $applicant = User::factory()->create();
        $applicant->assignRole($userRole);
        $application = RoleRequestApplication::query()->create([
            'user_id' => $applicant->getKey(),
            'requested_role_id' => $fundManagerRole->getKey(),
            'status_id' => $statuses['pending']->getKey(),
            'request_reason' => 'I have experience managing a community program.',
        ]);
        $fundManager = User::factory()->create();
        $fundManager->assignRole($fundManagerRole);
        $service = app(RoleRequestApplicationService::class);

        foreach (['approve', 'reject'] as $action) {
            try {
                $service->{$action}(
                    (int) $application->getKey(),
                    $fundManager,
                    'Review not authorized.'
                );
                $this->fail('A Fund Manager must not review role applications.');
            } catch (AuthorizationException) {
                $this->assertSame(
                    $statuses['pending']->getKey(),
                    $application->fresh()->status_id
                );
            }
        }

        $reviewerRole = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $reviewerRole->givePermissionTo(collect([
            'manage system permissions',
            'review role applications',
        ])->map(fn (string $name) => Permission::query()->create([
            'name' => $name,
            'guard_name' => 'web',
        ])));
        $reviewer = User::factory()->create();
        $reviewer->assignRole($reviewerRole);
        $service->reject(
            (int) $application->getKey(),
            $reviewer,
            'Please provide additional details.'
        );

        $this->assertSame($statuses['rejected']->getKey(), $application->fresh()->status_id);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $reviewer->getKey(),
            'action' => 'Rejected',
            'module' => 'Role Application',
            'subject_type' => $application->getMorphClass(),
            'subject_id' => $application->getKey(),
        ]);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertTrue($applicant->fresh()->hasRole($userRole));
    }

    public function test_failed_role_activity_log_rolls_back_approval_and_snapshot(): void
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
        $applicant = User::factory()->create();
        $applicant->assignRole($userRole);
        $application = RoleRequestApplication::query()->create([
            'user_id' => $applicant->getKey(),
            'requested_role_id' => $fundManagerRole->getKey(),
            'status_id' => $statuses['pending']->getKey(),
            'request_reason' => 'I have experience managing a community program.',
        ]);
        $shouldFail = true;
        ActivityLog::creating(static function (ActivityLog $log) use (&$shouldFail): void {
            if ($shouldFail && $log->action === 'Role Assigned') {
                $shouldFail = false;
                throw new RuntimeException('Simulated activity-log insert failure.');
            }
        });

        try {
            app(RoleRequestApplicationService::class)->approve(
                (int) $application->getKey(),
                $reviewer
            );
            $this->fail('A failed role activity log must roll back the application review.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Simulated activity-log insert failure.',
                $exception->getMessage()
            );
        }

        $freshApplication = $application->fresh();
        $this->assertSame([$userRole->getKey()], $applicant->fresh()->roles()->pluck('roles.id')->all());
        $this->assertSame($statuses['pending']->getKey(), $freshApplication->status_id);
        $this->assertNull($freshApplication->reviewed_by);
        $this->assertNull($freshApplication->reviewed_at);
        $this->assertNull($freshApplication->previous_roles);
        $this->assertDatabaseMissing('activity_logs', [
            'subject_type' => $applicant->getMorphClass(),
            'subject_id' => $applicant->getKey(),
            'action' => 'Role Assigned',
        ]);
    }

    public function test_approved_fund_manager_role_replaces_the_user_role(): void
    {
        $this->seed(MessageSeeder::class);

        [$userRole, $fundManagerRole, $statuses] = $this->roleApplicationFixtures();
        $fundManagerRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'view funds',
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

        $applicant = User::factory()->create();
        $applicant->assignRole($userRole);
        $reviewer = User::factory()->create();
        $reviewer->assignRole($reviewerRole);

        $this->actingAs($applicant)
            ->post(route('role-applications.store'), [
                'role' => 'fund-manager',
                'request_reason' => 'I have experience managing community funds.',
            ])
            ->assertRedirect(route('role-applications.index'));

        $this->assertTrue($applicant->fresh()->hasRole($userRole));
        $this->assertCount(1, $applicant->fresh()->roles);

        $application = RoleRequestApplication::query()->firstOrFail();
        $this->actingAs($reviewer)
            ->patch(route('role.role-applications.approve', [
                'roleSlug' => 'super-admin',
                'roleRequestApplication' => $application,
            ]))
            ->assertRedirect();

        $updatedApplicant = $applicant->fresh();
        $this->assertTrue($updatedApplicant->hasRole($fundManagerRole));
        $this->assertFalse($updatedApplicant->hasRole($userRole));
        $this->assertCount(1, $updatedApplicant->roles);
        $this->assertTrue($fundManagerRole->fresh()->hasPermissionTo('view funds'));
        $this->assertRoleChangeLogged($applicant, $reviewer, $userRole, $fundManagerRole);
        $this->assertDatabaseHas('role_request_applications', [
            'id' => $application->getKey(),
            'status_id' => $statuses['approved']->getKey(),
        ]);
        $this->assertSame(
            [['id' => $userRole->getKey(), 'name' => 'user']],
            $application->fresh()->previous_roles
        );
        $this->assertSame($reviewer->getKey(), $application->fresh()->reviewed_by);
        $this->assertNotNull($application->fresh()->reviewed_at);
    }

    public function test_approved_application_cannot_replay_over_later_role_changes(): void
    {
        [$userRole, $fundManagerRole, $statuses] = $this->roleApplicationFixtures();
        $reviewerRole = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $reviewerRole->givePermissionTo(collect([
            'manage system permissions',
            'review role applications',
        ])->map(fn (string $name) => Permission::query()->create([
            'name' => $name,
            'guard_name' => 'web',
        ])));
        $reviewer = User::factory()->create();
        $reviewer->assignRole($reviewerRole);
        $applicant = User::factory()->create();
        $applicant->assignRole($userRole);
        $application = RoleRequestApplication::query()->create([
            'user_id' => $applicant->getKey(),
            'requested_role_id' => $fundManagerRole->getKey(),
            'status_id' => $statuses['pending']->getKey(),
            'request_reason' => 'I have experience managing community funds.',
        ]);

        app(RoleRequestApplicationService::class)->approve(
            (int) $application->getKey(),
            $reviewer
        );

        $laterRole = Role::query()->create([
            'name' => 'later-role',
            'guard_name' => 'web',
        ]);
        $applicant->syncRoles([$laterRole]);

        try {
            app(RoleAssignmentInterface::class)->replaceRoleForApprovedApplication(
                $application->fresh(),
                $reviewer
            );
            $this->fail('A stale approved application must not overwrite newer role assignments.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'The applicant roles changed after this application was reviewed.',
                $exception->errors()['application'][0]
            );
        }

        $this->assertSame([$laterRole->getKey()], $applicant->fresh()->roles()->pluck('roles.id')->all());
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(
            1,
            ActivityLog::query()
                ->where('subject_type', $applicant->getMorphClass())
                ->where('subject_id', $applicant->getKey())
                ->where('action', 'Role Assigned')
                ->count()
        );
    }

    public function test_legacy_default_role_is_removed_from_approved_applicants(): void
    {
        [$userRole, $fundManagerRole, $statuses] = $this->roleApplicationFixtures();

        $approvedApplicant = User::factory()->create();
        $approvedApplicant->assignRole($userRole, $fundManagerRole);
        RoleRequestApplication::query()->create([
            'user_id' => $approvedApplicant->getKey(),
            'requested_role_id' => $fundManagerRole->getKey(),
            'status_id' => $statuses['approved']->getKey(),
            'request_reason' => 'I have experience managing community funds.',
        ]);

        $pendingApplicant = User::factory()->create();
        $pendingApplicant->assignRole($userRole);
        RoleRequestApplication::query()->create([
            'user_id' => $pendingApplicant->getKey(),
            'requested_role_id' => $fundManagerRole->getKey(),
            'status_id' => $statuses['pending']->getKey(),
            'request_reason' => 'I have experience managing community funds.',
        ]);

        (require database_path(
            'migrations/2026_12_19_150200_remove_default_role_from_approved_applicants.php'
        ))->up();

        $this->assertDatabaseHas('users', ['id' => $approvedApplicant->getKey()]);
        $this->assertDatabaseHas('role_request_applications', [
            'user_id' => $approvedApplicant->getKey(),
            'requested_role_id' => $fundManagerRole->getKey(),
        ]);
        $this->assertTrue($approvedApplicant->fresh()->hasRole($fundManagerRole));
        $this->assertFalse($approvedApplicant->fresh()->hasRole($userRole));
        $this->assertTrue($pendingApplicant->fresh()->hasRole($userRole));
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

        $this->get(route('role-applications.index'))
            ->assertOk()
            ->assertSee('4 years');

        $application->detail->update(['years_of_experience' => 1]);

        $this->get(route('role-applications.index'))
            ->assertOk()
            ->assertSee('1 year')
            ->assertDontSee('1 years');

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

        $this->get(route('role-applications.documents.view', [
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
        $this->get(route('role-applications.documents.view', [
            'roleRequestApplication' => $application,
            'document' => $media,
        ]))->assertForbidden();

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
            'Congratulations! Your Fund Manager role has been approved by the Super Admin. Please log out and log in again to access your Fund Manager Dashboard.',
            $notification->data['message']
        );
        $this->assertSame('role_application.approved', $notification->data['event']);
        $this->assertStringStartsWith(
            route('role-assignment.refresh', ['user' => $applicant->getKey()]),
            $notification->data['action_url']
        );
        $this->assertSame('GET', $notification->data['action_method']);
        $this->assertTrue($applicant->fresh()->hasRole('fund-manager'));
        $this->assertFalse($applicant->fresh()->hasRole('user'));
        $this->assertCount(1, $applicant->fresh()->roles);
        $this->assertRoleChangeLogged(
            $applicant,
            $reviewer,
            $userRole,
            $fundManagerRole,
            'Approved after review.'
        );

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
        $legacyRole = Role::query()->create([
            'name' => 'legacy-reviewer',
            'guard_name' => 'web',
        ]);
        $secondApplicant->assignRole($legacyRole);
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
            'reviewed_by' => $reviewer->getKey(),
            'review_note' => 'Please provide more relevant experience.',
        ]);
        $this->assertSame(
            [
                ['id' => $userRole->getKey(), 'name' => 'user'],
                ['id' => $legacyRole->getKey(), 'name' => 'legacy-reviewer'],
            ],
            $rejection->fresh()->previous_roles
        );
        $this->assertNotNull($rejection->fresh()->reviewed_at);
        $this->assertSame(
            [$userRole->getKey(), $legacyRole->getKey()],
            $secondApplicant->fresh()->roles()->orderBy('roles.id')->pluck('roles.id')->all()
        );
        $rejectionNotification = $secondApplicant->notifications()->firstOrFail();
        $this->assertSame('Role application rejected', $rejectionNotification->data['title']);
        $this->assertSame('role_application.rejected', $rejectionNotification->data['event']);
        $this->assertStringNotContainsString(
            'Please provide more relevant experience.',
            json_encode($rejectionNotification->data)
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

    public function test_assistance_admin_role_request_replaces_current_role_and_approved_user_reaches_dashboard(): void
    {
        $this->seed(MessageSeeder::class);

        [$userRole, $fundManagerRole, $statuses] = $this->roleApplicationFixtures();
        $assistanceAdminRole = Role::query()->firstOrCreate([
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
        $applicant->assignRole($fundManagerRole);

        $this->actingAs($applicant)
            ->post(route('role-applications.store'), [
                'role' => 'assistance-admin',
                'request_reason' => 'I have experience managing assistance programs.',
            ])
            ->assertRedirect(route('role-applications.index'));

        $this->assertTrue($applicant->fresh()->hasRole($fundManagerRole));
        $this->assertCount(1, $applicant->fresh()->roles);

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
        $this->assertFalse($applicant->fresh()->hasRole('fund-manager'));
        $this->assertCount(1, $applicant->fresh()->roles);
        $this->assertSame(1, $applicant->notifications()->count());
        $this->assertSame(1, $reviewer->notifications()->count());
        $notification = $applicant->notifications()->firstOrFail();
        $this->assertSame('Assistance Admin Application Approved!', $notification->data['title']);
        $this->assertSame(
            'Congratulations! Your Assistance Admin role has been approved by the Super Admin. Please log out and log in again to access your Assistance Admin Dashboard.',
            $notification->data['message']
        );
        $this->assertSame('role_application.approved', $notification->data['event']);
        $this->assertStringStartsWith(
            route('role-assignment.refresh', ['user' => $applicant->getKey()]),
            $notification->data['action_url']
        );
        $this->assertSame('GET', $notification->data['action_method']);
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
        $additionalRole = Role::query()->create([
            'name' => 'additional-member-role',
            'guard_name' => 'web',
        ]);
        $rejectedApplicant->assignRole([$userRole, $additionalRole]);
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
        $this->assertSame(1, $applicant->notifications()->count());
        $this->assertSame(1, $rejectedApplicant->notifications()->count());
        $rejectionNotification = $rejectedApplicant->notifications()->firstOrFail();
        $this->assertSame('Role application rejected', $rejectionNotification->data['title']);
        $this->assertSame('role_application.rejected', $rejectionNotification->data['event']);
        $this->assertStringNotContainsString(
            'Please provide additional details.',
            json_encode($rejectionNotification->data)
        );
        $this->assertFalse($rejectedApplicant->fresh()->hasRole('assistance-admin'));
        $this->assertTrue($rejectedApplicant->fresh()->hasRole($userRole));
        $this->assertTrue($rejectedApplicant->fresh()->hasRole($additionalRole));
        $this->assertCount(2, $rejectedApplicant->fresh()->roles);
        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'Role Assigned',
            'module' => 'User Management',
            'subject_type' => $rejectedApplicant->getMorphClass(),
            'subject_id' => $rejectedApplicant->getKey(),
        ]);
    }

    public function test_direct_role_assignment_cannot_bypass_a_pending_application(): void
    {
        [$userRole, $fundManagerRole, $statuses] = $this->roleApplicationFixtures();
        $reviewerRole = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $reviewerRole->givePermissionTo(collect([
            'manage users',
            'manage system permissions',
        ])->map(fn (string $name) => Permission::query()->create([
            'name' => $name,
            'guard_name' => 'web',
        ])));
        $reviewer = User::factory()->create();
        $reviewer->assignRole($reviewerRole);
        $applicant = User::factory()->create();
        $applicant->assignRole($userRole);
        $application = RoleRequestApplication::query()->create([
            'user_id' => $applicant->getKey(),
            'requested_role_id' => $fundManagerRole->getKey(),
            'status_id' => $statuses['pending']->getKey(),
            'request_reason' => 'I would like to manage funds.',
        ]);

        $this->actingAs($reviewer)
            ->put(route('role.users.update', [
                'roleSlug' => 'super-admin',
                'user' => $applicant,
            ]), [
                'first_name' => $applicant->first_name,
                'middle_name' => $applicant->middle_name,
                'last_name' => $applicant->last_name,
                'email' => $applicant->email,
                'password' => '',
                'password_confirmation' => '',
                'roles_present' => '1',
                'roles' => [$fundManagerRole->getKey()],
            ])
            ->assertSessionHasErrors('roles');

        $this->get(route('role.users.edit', [
            'roleSlug' => 'super-admin',
            'user' => $applicant,
        ]))
            ->assertOk()
            ->assertSee('Role application pending')
            ->assertSee('Review role application')
            ->assertDontSee('name="roles[]"', false)
            ->assertDontSee('name="roles_present"', false);

        $this->assertTrue($applicant->fresh()->hasRole($userRole));
        $this->assertFalse($applicant->fresh()->hasRole($fundManagerRole));
        $this->assertDatabaseHas('role_request_applications', [
            'id' => $application->getKey(),
            'status_id' => $statuses['pending']->getKey(),
        ]);
        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'Role Assigned',
            'module' => 'User Management',
            'subject_type' => $applicant->getMorphClass(),
            'subject_id' => $applicant->getKey(),
        ]);

        try {
            app(RoleAssignmentInterface::class)->assignRole(
                $applicant,
                $fundManagerRole,
                ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
                $reviewer
            );
            $this->fail('A pending role application must block direct staff-role assignment.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'This user has a pending role application. Approve or reject it through the role application review flow.',
                $exception->errors()['roles'][0]
            );
        }

        $this->assertTrue($applicant->fresh()->hasRole($userRole));
        $this->assertFalse($applicant->fresh()->hasRole($fundManagerRole));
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

    private function assertRoleChangeLogged(
        User $subject,
        User $actor,
        Role $oldRole,
        Role $newRole,
        ?string $reason = null
    ): void {
        $log = ActivityLog::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->where('action', 'Role Assigned')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($actor->getKey(), $log->user_id);
        $this->assertSame($oldRole->getKey(), $log->properties['old_role_id']);
        $this->assertSame($oldRole->name, $log->properties['old_role_name']);
        $this->assertSame($newRole->getKey(), $log->properties['new_role_id']);
        $this->assertSame($newRole->name, $log->properties['new_role_name']);
        $this->assertSame(ActivityLog::ROLE_CHANGE_APPROVAL, $log->properties['change_type']);
        $this->assertSame($reason, $log->properties['reason']);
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
