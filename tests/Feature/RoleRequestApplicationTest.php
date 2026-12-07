<?php

namespace Tests\Feature;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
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

    public function test_role_application_saves_background_and_optional_private_documents(): void
    {
        Storage::fake('private');

        $userRole = Role::query()->create(['name' => 'user', 'guard_name' => 'web']);
        $fundManagerRole = Role::query()->create([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);

        $user = User::factory()->create();
        $user->assignRole($userRole);

        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'status',
            'name' => 'Status',
            'is_active' => true,
        ]);
        $pendingStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'pending',
            'value' => 'Pending',
            'label' => 'Pending',
            'is_active' => true,
        ]);

        $documentCategory = MasterDataCategory::query()->create([
            'key' => 'document_type',
            'name' => 'Document type',
            'is_active' => true,
        ]);
        $documentType = MasterDataItem::query()->create([
            'master_data_category_id' => $documentCategory->id,
            'key' => 'resume',
            'value' => 'Resume',
            'label' => 'Resume',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('role.role-applications.store', ['roleSlug' => 'user']), [
                'role' => 'fund-manager',
                'request_reason' => 'I have experience supporting community programs.',
                'organization_name' => 'Community Foundation',
                'job_title' => 'Program Coordinator',
                'years_of_experience' => 4,
                'education' => 'Bachelor degree in social work',
                'experience_summary' => 'Managed community support projects and volunteers.',
                'documents' => [
                    $documentType->id => [
                        'document_type_id' => $documentType->id,
                        'file' => UploadedFile::fake()->create('resume.pdf', 500, 'application/pdf'),
                    ],
                ],
            ])
            ->assertRedirect(route('role.role-applications.index', ['roleSlug' => 'user']));

        $application = RoleRequestApplication::query()
            ->with(['detail', 'documents'])
            ->firstOrFail();

        $this->assertSame($pendingStatus->id, $application->status_id);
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
            'status_id' => $pendingStatus->getKey(),
            'request_reason' => 'Another applicant private reason.',
        ]);

        $document = $application->documents->firstOrFail();
        $this->assertSame($documentType->id, $document->document_type_id);
        Storage::disk('private')->assertExists($document->file_path);

        $this->get(route('role.role-applications.documents.download', [
            'roleSlug' => 'user',
            'roleRequestApplication' => $application,
            'document' => $document,
        ]))->assertOk();

        $documentViewer = User::factory()->create();
        $documentViewer->assignRole($userRole);
        $this->actingAs($documentViewer)
            ->get(route('role.role-applications.documents.download', [
                'roleSlug' => 'user',
                'roleRequestApplication' => $application,
                'document' => $document,
            ]))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('role.role-applications.index', ['roleSlug' => 'user']))
            ->assertOk()
            ->assertSee('Community Foundation')
            ->assertSee('Program Coordinator')
            ->assertSee('I have experience supporting community programs.')
            ->assertDontSee('Another applicant private reason.');

        $this->actingAs($secondApplicant)
            ->get(route('role.role-applications.index', ['roleSlug' => 'user']))
            ->assertOk()
            ->assertSee('Another applicant private reason.')
            ->assertDontSee('I have experience supporting community programs.');
    }
}
