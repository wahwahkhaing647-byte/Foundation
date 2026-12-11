<?php

namespace Tests\Feature;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Database\Seeders\MessageSeeder;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RoleRequestApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleRequestApplicationTest extends TestCase
{
    use RefreshDatabase;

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
