<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinancialAssistanceApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_application_is_separate_from_role_requests_and_stores_private_media(): void
    {
        Storage::fake('private');
        $this->assertFalse(Schema::hasTable('documents'));
        [$project, $statuses] = $this->projectFixture();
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
            ->assertSee('Your financial assistance application was submitted.')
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
        $otherUser = $this->userWithPermission('submit assistance applications');

        $this->actingAs($applicant)
            ->get(route('financial-assistance-applications.show', $application))
            ->assertOk()
            ->assertSee($application->home_address)
            ->assertSee('Current situation');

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
            ])
            ->assertRedirect(route('financial-assistance-applications.show', $application));

        $this->assertDatabaseHas('financial_assistance_applications', [
            'id' => $application->id,
            'status_id' => $statuses['approved']->id,
            'reviewed_by' => $reviewer->id,
            'review_note' => 'Approved after reviewing the request.',
        ]);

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

        $this->actingAs($reviewer)
            ->patch(route('financial-assistance-applications.reject', $application), [
                'review_note' => 'A second review is not allowed.',
            ])
            ->assertSessionHasErrors('application');

        $this->actingAs($applicant)
            ->get(route('financial-assistance-applications.edit', $application))
            ->assertForbidden();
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
            'current_situation' => 'Our household has recently lost its main source of income.',
        ];
        $this->actingAs($applicant)
            ->get(route('financial-assistance-applications.edit', $application))
            ->assertOk()
            ->assertSee('1250.00');

        $this->put(route('financial-assistance-applications.update', $application), $updated)
            ->assertRedirect(route('financial-assistance-applications.show', $application));

        $this->get(route('financial-assistance-applications.show', $application))
            ->assertOk()
            ->assertSee('Your financial assistance application was updated.')
            ->assertSee('Our household has recently lost its main source of income.');
        $this->assertDatabaseHas('financial_assistance_applications', [
            'id' => $application->id,
            'requested_amount' => '1750.00',
            'current_situation' => $updated['current_situation'],
        ]);
    }

    public function test_closed_project_cannot_accept_an_assistance_application(): void
    {
        [$project, $statuses] = $this->projectFixture();
        $user = $this->userWithPermission('submit assistance applications');
        $project->update([
            'application_availability_id' => $statuses['inactive']->id,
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
        $user = User::factory()->create();
        $user->givePermissionTo($permission);

        return $user;
    }

    private function validApplication(): array
    {
        return [
            'requested_amount' => '1250.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '123 Example Street, Sample City',
            'family_member_count' => 3,
            'reason' => 'We need support to cover essential education costs.',
            'current_situation' => 'My family is currently experiencing financial hardship.',
        ];
    }
}
