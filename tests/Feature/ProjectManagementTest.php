<?php

namespace Tests\Feature;

use App\Contracts\ActivityLogInterface;
use App\Contracts\DonationPaymentInterface;
use App\Models\Category;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Repositories\ActivityLogRepository;
use App\Services\ActivityLogService;
use App\Services\DonationCertificateService;
use App\Services\Donations;
use App\Services\GeneralSupportSettings;
use App\Services\ProjectFundTotals;
use App\Services\Projects;
use App\Support\AdminDashboardAccess;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use Database\Seeders\MessageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_list_supports_search_and_status_filter_and_blocks_delete_with_projects(): void
    {
        [$user, $roleSlug] = $this->projectManager();
        [$active, $inactive] = $this->statusItems();
        $category = $this->category($user, $active, 'Education');
        $otherCategory = $this->category($user, $inactive, 'Health');

        $this->actingAs($user)
            ->get(route('role.categories.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('data-live-search', false)
            ->assertSee('data-live-input', false)
            ->assertSee('Education')
            ->assertSee('Health');

        $this->actingAs($user)
            ->get(route('role.categories.index', [
                'roleSlug' => $roleSlug,
                'search' => 'Education',
                'status_id' => $category->status_id,
            ]))
            ->assertOk()
            ->assertSee('Education')
            ->assertDontSee('Health');

        $this->actingAs($user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('role.categories.index', [
                'roleSlug' => $roleSlug,
                'search' => 'H',
            ]))
            ->assertOk()
            ->assertSee('Health')
            ->assertDontSee('Education');

        $this->actingAs($user)
            ->get(route('role.categories.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('Create category')
            ->assertSee('Active')
            ->assertSee('Inactive')
            ->assertDontSee('Pending');

        $this->actingAs($user)
            ->get(route('role.categories.edit', [
                'roleSlug' => $roleSlug,
                'id' => $category->id,
            ]))
            ->assertOk()
            ->assertSee('Edit category')
            ->assertSee($category->name);

        Project::query()->create($this->projectData($user, $category, $active, $inactive));

        $this->actingAs($user)
            ->get(route('role.categories.show', [
                'roleSlug' => $roleSlug,
                'id' => $category->id,
            ]))
            ->assertOk()
            ->assertSee('Associated projects')
            ->assertSee('1');

        $this->from(route('role.categories.index', ['roleSlug' => $roleSlug]))
            ->delete(route('role.categories.destroy', [
                'roleSlug' => $roleSlug,
                'id' => $category->id,
            ]))
            ->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $this->delete(route('role.categories.destroy', [
            'roleSlug' => $roleSlug,
            'id' => $otherCategory->id,
        ]))->assertRedirect(route('role.categories.index', ['roleSlug' => $roleSlug]));

        $this->assertDatabaseMissing('categories', ['id' => $otherCategory->id]);
    }

    public function test_role_prefixed_category_edit_and_delete_use_the_category_id(): void
    {
        [$user, $roleSlug] = $this->projectManager();
        [$active, $inactive] = $this->statusItems();
        $category = $this->category($user, $active, 'Editable category');
        $protectedCategory = $this->category($user, $inactive, 'Protected category');

        $this->actingAs($user)
            ->get(route('role.categories.edit', [
                'roleSlug' => $roleSlug,
                'id' => $category->id,
            ]))
            ->assertOk()
            ->assertSee('Edit category')
            ->assertSee($category->name);

        Project::query()->create(
            $this->projectData($user, $protectedCategory, $active, $inactive)
        );

        $this->from(route('role.categories.index', ['roleSlug' => $roleSlug]))
            ->delete(route('role.categories.destroy', [
                'roleSlug' => $roleSlug,
                'id' => $protectedCategory->id,
            ]))
            ->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $protectedCategory->id]);

        $this->delete(route('role.categories.destroy', [
            'roleSlug' => $roleSlug,
            'id' => $category->id,
        ]))->assertRedirect(route('role.categories.index', ['roleSlug' => $roleSlug]));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_image_can_be_uploaded_and_replaced(): void
    {
        Storage::fake('private');

        [$user, $roleSlug] = $this->projectManager();
        [$active] = $this->statusItems();

        $this->actingAs($user)
            ->get(route('role.categories.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('Category image');

        $this->post(route('role.categories.store', ['roleSlug' => $roleSlug]), [
            'name' => 'Education',
            'description' => 'Education support projects.',
            'status_id' => $this->categoryStatusItem('active')->id,
            'image' => UploadedFile::fake()->image('category-cover.png'),
        ])->assertRedirect(route('role.categories.index', ['roleSlug' => $roleSlug]));

        $category = Category::query()->where('name', 'Education')->firstOrFail();
        $this->assertSame($user->id, $category->created_by);
        $existingMedia = $category->media()->firstOrFail();
        $existingImageUrl = route('categories.image', [
            'id' => $category->id,
            'v' => $existingMedia->cacheVersion(),
        ]);
        Storage::disk('private')->assertExists($existingMedia->url);

        $this->actingAs($user)
            ->get(route('role.categories.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee($category->created_at->format('M j, Y'))
            ->assertSee($existingImageUrl, false);

        $this->get(route('role.categories.edit', [
            'roleSlug' => $roleSlug,
            'id' => $category->id,
        ]))
            ->assertOk()
            ->assertSee($category->created_at->format('M j, Y g:i A'))
            ->assertSee('category-cover.png')
            ->assertDontSee('No file chosen');

        $this->get(route('categories.image', ['id' => $category->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($existingImageUrl, false);

        $this->get(route('categories.image', ['id' => $category->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->put(route('role.categories.update', [
            'roleSlug' => $roleSlug,
            'id' => $category->id,
        ]), [
            'name' => $category->name,
            'description' => $category->description,
            'status_id' => $this->categoryStatusItem('active')->id,
            'image' => UploadedFile::fake()->image('replacement-cover.png'),
        ])->assertRedirect(route('role.categories.index', ['roleSlug' => $roleSlug]));

        $replacement = $category->fresh()->media()->firstOrFail();
        $this->assertNotSame($existingMedia->url, $replacement->url);
        $replacementImageUrl = route('categories.image', [
            'id' => $category->id,
            'v' => $replacement->cacheVersion(),
        ]);
        $this->assertNotSame($existingImageUrl, $replacementImageUrl);
        $this->assertSame(1, $category->fresh()->media()->count());
        Storage::disk('private')->assertMissing($existingMedia->url);
        Storage::disk('private')->assertExists($replacement->url);

        $this->get(route('role.categories.edit', [
            'roleSlug' => $roleSlug,
            'id' => $category->id,
        ]))
            ->assertOk()
            ->assertSee('replacement-cover.png')
            ->assertDontSee('No file chosen');

        $this->actingAs($user)
            ->get(route('role.categories.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee($replacementImageUrl, false)
            ->assertDontSee($existingImageUrl, false);

        $category->update([
            'status_id' => $this->categoryStatusItem('inactive')->id,
        ]);

        $this->actingAs($user)
            ->get(route('categories.image', ['id' => $category->id]))
            ->assertOk();

        $this->actingAs(User::factory()->create())
            ->get(route('categories.image', ['id' => $category->id]))
            ->assertNotFound();
    }

    public function test_category_status_seeder_adds_only_active_and_inactive_and_migrates_existing_categories(): void
    {
        (new MasterDataCategorySeeder)->run();

        $generalStatus = MasterDataCategory::query()
            ->where('key', 'status')
            ->firstOrFail();
        $legacyStatuses = collect([
            ['key' => 'active', 'value' => 'Active'],
            ['key' => 'pending', 'value' => 'Pending'],
        ])->map(fn (array $status): MasterDataItem => MasterDataItem::query()->create([
            'master_data_category_id' => $generalStatus->id,
            'key' => $status['key'],
            'value' => $status['value'],
            'label' => $status['value'],
            'is_active' => true,
        ]));
        $user = User::factory()->create();
        $activeCategory = Category::query()->create([
            'name' => 'Active category',
            'created_by' => $user->id,
            'status_id' => $legacyStatuses[0]->id,
        ]);
        $pendingCategory = Category::query()->create([
            'name' => 'Pending category',
            'created_by' => $user->id,
            'status_id' => $legacyStatuses[1]->id,
        ]);

        (new MasterDataItemSeeder)->run();

        $categoryStatus = MasterDataCategory::query()
            ->where('key', 'category-status')
            ->firstOrFail();
        $this->assertSame(
            ['active', 'inactive'],
            MasterDataItem::query()
                ->where('master_data_category_id', $categoryStatus->id)
                ->orderBy('key')
                ->pluck('key')
                ->all()
        );
        $this->assertDatabaseHas('categories', [
            'id' => $activeCategory->id,
            'status_id' => MasterDataItem::query()
                ->where('master_data_category_id', $categoryStatus->id)
                ->where('key', 'active')
                ->value('id'),
        ]);
        $this->assertDatabaseHas('categories', [
            'id' => $pendingCategory->id,
            'status_id' => MasterDataItem::query()
                ->where('master_data_category_id', $categoryStatus->id)
                ->where('key', 'inactive')
                ->value('id'),
        ]);
    }

    public function test_category_form_and_filter_use_only_category_status_items(): void
    {
        [$user, $roleSlug] = $this->projectManager();
        [$projectActive, $projectInactive] = $this->statusItems();
        $categoryActive = $this->categoryStatusItem('active');
        $categoryInactive = $this->categoryStatusItem('inactive');
        $activeCategory = $this->category($user, $projectActive, 'Education');
        $this->category($user, $projectInactive, 'Health');

        $this->actingAs($user)
            ->get(route('role.categories.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('value="'.$categoryActive->id.'"', false)
            ->assertSee('value="'.$categoryInactive->id.'"', false)
            ->assertDontSee('Pending');

        $this->actingAs($user)
            ->get(route('role.categories.index', [
                'roleSlug' => $roleSlug,
                'status_id' => $categoryActive->id,
            ]))
            ->assertOk()
            ->assertSee('Education')
            ->assertDontSee('Health');
    }

    public function test_home_lists_active_categories_without_public_projects(): void
    {
        $user = User::factory()->create();
        $activeCategoryStatus = $this->categoryStatusItem('active');
        $inactiveCategoryStatus = $this->categoryStatusItem('inactive');

        Category::query()->create([
            'name' => 'Water',
            'description' => 'Water support',
            'created_by' => $user->id,
            'status_id' => $activeCategoryStatus->id,
        ]);
        Category::query()->create([
            'name' => 'Inactive category',
            'description' => 'Not publicly visible',
            'created_by' => $user->id,
            'status_id' => $inactiveCategoryStatus->id,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Water')
            ->assertDontSee('Inactive category')
            ->assertDontSee('No active categories are currently available.');
    }

    public function test_projects_only_accept_active_categories_and_keep_existing_inactive_assignments(): void
    {
        Storage::fake('private');

        [$user, $roleSlug] = $this->projectManager();
        [$active, $inactive] = $this->statusItems();
        $activeCategory = $this->category($user, $active, 'Active category');
        $inactiveCategory = $this->category($user, $inactive, 'Inactive category');

        $this->actingAs($user)
            ->get(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('Active category')
            ->assertDontSee('Inactive category');

        $payload = $this->projectData($user, $activeCategory, $active, $inactive);
        $this->from(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->post(route('role.projects.store', ['roleSlug' => $roleSlug]), $payload)
            ->assertRedirect(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->assertSessionHasErrors('image');

        $payload = $this->projectData($user, $inactiveCategory, $active, $inactive);
        $this->from(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->post(route('role.projects.store', ['roleSlug' => $roleSlug]), $payload)
            ->assertRedirect(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->assertSessionHasErrors('category_id');

        $legacyStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $active->master_data_category_id,
            'key' => 'pending',
            'value' => 'Pending',
            'label' => 'Pending',
            'is_active' => true,
        ]);
        $payload = $this->projectData($user, $activeCategory, $active, $inactive);
        $payload['status_id'] = $legacyStatus->id;
        $payload['image'] = UploadedFile::fake()->image('pending-project.png');
        $this->from(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->post(route('role.projects.store', ['roleSlug' => $roleSlug]), $payload)
            ->assertRedirect(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->assertSessionHasErrors('status_id');

        $payload = $this->projectData($user, $activeCategory, $active, $inactive);
        $requestedProjectCode = $payload['project_code'];
        $payload['image'] = UploadedFile::fake()->image('project-cover.png');
        $this->post(route('role.projects.store', ['roleSlug' => $roleSlug]), $payload)
            ->assertRedirect(route('role.projects.index', ['roleSlug' => $roleSlug]));

        $project = Project::query()->where('name', $payload['name'])->firstOrFail();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->getKey(),
            'action' => 'Created',
            'module' => 'Project',
            'subject_type' => $project->getMorphClass(),
            'subject_id' => $project->getKey(),
        ]);
        $this->assertNotSame($requestedProjectCode, $project->project_code);
        $this->assertNotEmpty($project->project_code);
        $projectImage = $project->media()->firstOrFail();
        Storage::disk('private')->assertExists($projectImage->url);
        $activeCategory->update(['status_id' => $this->categoryStatusItem('inactive')->id]);

        $this->actingAs($user)
            ->get(route('role.projects.edit', [
                'roleSlug' => $roleSlug,
                'id' => $project->id,
            ]))
            ->assertOk()
            ->assertSee('existing assignment');

        $payload['name'] = 'Updated without changing category';
        $this->put(route('role.projects.update', [
            'roleSlug' => $roleSlug,
            'id' => $project->id,
        ]), $payload)
            ->assertRedirect(route('role.projects.index', ['roleSlug' => $roleSlug]));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'category_id' => $activeCategory->id,
            'name' => 'Updated without changing category',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->getKey(),
            'action' => 'Updated',
            'module' => 'Project',
            'subject_type' => $project->getMorphClass(),
            'subject_id' => $project->getKey(),
        ]);

        $payload['category_id'] = $inactiveCategory->id;
        $this->from(route('role.projects.edit', [
            'roleSlug' => $roleSlug,
            'id' => $project->id,
        ]))
            ->put(route('role.projects.update', [
                'roleSlug' => $roleSlug,
                'id' => $project->id,
            ]), $payload)
            ->assertRedirect(route('role.projects.edit', [
                'roleSlug' => $roleSlug,
                'id' => $project->id,
            ]))
            ->assertSessionHasErrors('category_id');
    }

    public function test_project_target_fund_amount_requires_at_least_one_thousand_in_thousand_increments(): void
    {
        Storage::fake('private');

        [$user, $roleSlug] = $this->projectManager();
        [$active, $inactive] = $this->statusItems();
        $category = $this->category($user, $active, 'Education');
        $payload = $this->projectData($user, $category, $active, $inactive);
        $payload['image'] = UploadedFile::fake()->image('project-cover.png');

        $this->actingAs($user)
            ->get(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('min="1000"', false)
            ->assertSee('step="1000"', false);

        $payload['target_fund_amount'] = '1000';
        $payload['image'] = UploadedFile::fake()->image('minimum-fund.png');
        $this->post(route('role.projects.store', ['roleSlug' => $roleSlug]), $payload)
            ->assertRedirect(route('role.projects.index', ['roleSlug' => $roleSlug]));

        foreach (['999', '1500'] as $amount) {
            $payload['target_fund_amount'] = $amount;
            $payload['image'] = UploadedFile::fake()->image('invalid-fund.png');

            $this->from(route('role.projects.create', ['roleSlug' => $roleSlug]))
                ->post(route('role.projects.store', ['roleSlug' => $roleSlug]), $payload)
                ->assertRedirect(route('role.projects.create', ['roleSlug' => $roleSlug]))
                ->assertSessionHasErrors('target_fund_amount');
        }
    }

    public function test_projects_accept_multiple_images_and_preserve_existing_photos_when_updated(): void
    {
        Storage::fake('private');

        [$user, $roleSlug] = $this->projectManager();
        [$active, $inactive] = $this->statusItems();
        $category = $this->category($user, $active, 'Education');
        $payload = $this->projectData($user, $category, $active, $inactive);

        $this->actingAs($user)
            ->get(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('name="image[]"', false)
            ->assertSee('multiple', false);

        $payload['image'] = [
            UploadedFile::fake()->image('project-cover.png'),
            UploadedFile::fake()->create('invalid.txt', 1, 'text/plain'),
        ];
        $this->from(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->post(route('role.projects.store', ['roleSlug' => $roleSlug]), $payload)
            ->assertRedirect(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->assertSessionHasErrors('image.1');

        $payload['image'] = [
            UploadedFile::fake()->image('oversize.png')->size(2049),
        ];
        $this->from(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->post(route('role.projects.store', ['roleSlug' => $roleSlug]), $payload)
            ->assertRedirect(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->assertSessionHasErrors('image.0');

        $payload['image'] = [
            UploadedFile::fake()->image('project-cover.png'),
            UploadedFile::fake()->image('project-photo.png'),
        ];
        $this->post(route('role.projects.store', ['roleSlug' => $roleSlug]), $payload)
            ->assertRedirect(route('role.projects.index', ['roleSlug' => $roleSlug]));

        $project = Project::query()->where('name', $payload['name'])->firstOrFail();
        $originalImages = $project->media()->orderBy('id')->get();
        $this->assertCount(2, $originalImages);
        Storage::disk('private')->assertExists($originalImages[0]->url);
        Storage::disk('private')->assertExists($originalImages[1]->url);

        $category->media()->create([
            'url' => $originalImages[0]->url,
            'original_filename' => 'shared-cover.png',
            'mime_type' => $originalImages[0]->mime_type,
            'size' => $originalImages[0]->size,
            'uploaded_at' => now(),
        ]);

        $payload = $this->projectData($user, $category, $active, $inactive);
        $this->put(route('role.projects.update', [
            'roleSlug' => $roleSlug,
            'id' => $project->id,
        ]), $payload)
            ->assertRedirect(route('role.projects.index', ['roleSlug' => $roleSlug]));

        $preservedImages = $project->fresh()->media()->orderBy('id')->get();
        $this->assertSame(
            $originalImages->pluck('url')->all(),
            $preservedImages->pluck('url')->all()
        );
        Storage::disk('private')->assertExists($originalImages[0]->url);
        Storage::disk('private')->assertExists($originalImages[1]->url);

        $payload['image'] = [
            UploadedFile::fake()->image('replacement-cover.png'),
            UploadedFile::fake()->image('additional-photo.png'),
        ];
        $this->put(route('role.projects.update', [
            'roleSlug' => $roleSlug,
            'id' => $project->id,
        ]), $payload)
            ->assertRedirect(route('role.projects.index', ['roleSlug' => $roleSlug]));

        $updatedImages = $project->fresh()->media()->orderBy('id')->get();
        $this->assertCount(3, $updatedImages);
        $this->assertSame('replacement-cover.png', $updatedImages[0]->original_filename);
        $this->assertSame('project-photo.png', $updatedImages[1]->original_filename);
        $this->assertSame('additional-photo.png', $updatedImages[2]->original_filename);
        $this->assertSame($originalImages[0]->id, $updatedImages[0]->id);
        Storage::disk('private')->assertExists($originalImages[0]->url);
        Storage::disk('private')->assertExists($originalImages[1]->url);
        Storage::disk('private')->assertExists($updatedImages[0]->url);
        Storage::disk('private')->assertExists($updatedImages[1]->url);
        Storage::disk('private')->assertExists($updatedImages[2]->url);

        $payload['image'] = [
            UploadedFile::fake()->image('replacement-cover-again.png'),
        ];
        $this->put(route('role.projects.update', [
            'roleSlug' => $roleSlug,
            'id' => $project->id,
        ]), $payload)
            ->assertRedirect(route('role.projects.index', ['roleSlug' => $roleSlug]));

        Storage::disk('private')->assertMissing($updatedImages[0]->url);
        $projectImagesBeforeDelete = $project->fresh()->media()->orderBy('id')->get();
        $this->assertSame('replacement-cover-again.png', $projectImagesBeforeDelete[0]->original_filename);
        $this->assertCount(3, $projectImagesBeforeDelete);

        $this->get(route('role.projects.show', [
            'roleSlug' => $roleSlug,
            'id' => $project->id,
        ]))
            ->assertOk()
            ->assertSee('Project photo 2', false)
            ->assertSee('project-photo.png')
            ->assertSee('additional-photo.png');

        $this->get(route('public.projects.show', ['id' => $project->id]))
            ->assertOk()
            ->assertSee('project-photo.png')
            ->assertSee('additional-photo.png');

        $viewerRole = Role::query()->create([
            'name' => 'project-viewer',
            'guard_name' => 'web',
        ]);
        $viewerRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'view projects',
            'guard_name' => 'web',
        ]));
        $viewer = User::factory()->create();
        $viewer->assignRole($viewerRole);
        $this->actingAs($viewer)
            ->put(route('role.projects.update', [
                'roleSlug' => AdminDashboardAccess::slugFor($viewerRole),
                'id' => $project->id,
            ]), [
                ...$this->projectData($user, $category, $active, $inactive),
                'image' => [UploadedFile::fake()->image('unauthorized.png')],
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->delete(route('role.projects.destroy', [
                'roleSlug' => $roleSlug,
                'id' => $project->id,
            ]))
            ->assertRedirect(route('role.projects.index', ['roleSlug' => $roleSlug]));

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseMissing('media', [
            'mediable_type' => $project->getMorphClass(),
            'mediable_id' => $project->id,
        ]);
        $this->assertDatabaseHas('media', [
            'mediable_type' => $category->getMorphClass(),
            'mediable_id' => $category->id,
            'url' => $originalImages[0]->url,
        ]);
        Storage::disk('private')->assertExists($originalImages[0]->url);
        foreach ($projectImagesBeforeDelete as $image) {
            Storage::disk('private')->assertMissing($image->url);
        }
    }

    public function test_project_upload_failure_rolls_back_media_records_and_stored_files(): void
    {
        Storage::fake('private');

        [$user] = $this->projectManager();
        [$active, $inactive] = $this->statusItems();
        $category = $this->category($user, $active, 'Education');
        $payload = $this->projectData($user, $category, $active, $inactive);
        $payload['image'] = [
            UploadedFile::fake()->image('cover.png'),
            UploadedFile::fake()->image('photo.png'),
        ];

        $activityLogs = \Mockery::mock(ActivityLogInterface::class);
        $activityLogs->shouldReceive('append')
            ->once()
            ->andThrow(new RuntimeException('Activity log failed.'));
        $this->app->instance(ActivityLogInterface::class, $activityLogs);
        $this->app->forgetInstance(ActivityLogService::class);
        $this->app->forgetInstance(Projects::class);

        $failed = false;
        try {
            app(Projects::class)->create($payload);
        } catch (RuntimeException $exception) {
            $failed = $exception->getMessage() === 'Activity log failed.';
        }

        $this->assertTrue($failed);
        $this->assertDatabaseMissing('projects', ['name' => $payload['name']]);
        $this->assertSame(
            0,
            DB::table('media')
                ->where('mediable_type', Project::class)
                ->count()
        );
        Storage::disk('private')->assertDirectoryEmpty('uploads');
    }

    public function test_project_list_filters_and_multistep_form_render(): void
    {
        [$user, $roleSlug] = $this->projectManager();
        [$active, $inactive] = $this->statusItems();
        $category = $this->category($user, $active, 'Education');
        $project = Project::query()->create($this->projectData($user, $category, $inactive, $active));

        $this->actingAs($user)
            ->get(route('role.projects.index', [
                'roleSlug' => $roleSlug,
                'search' => $project->project_code,
                'category_id' => $category->id,
                'status_id' => $inactive->id,
            ]))
            ->assertOk()
            ->assertSee($project->project_code)
            ->assertSee('Project')
            ->assertSee('Category')
            ->assertSee('Project status')
            ->assertSee('New project')
            ->assertSee(route('role.projects.index', ['roleSlug' => $roleSlug]), false);

        $this->get(route('role.projects.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('Project Management')
            ->assertSee('Categories')
            ->assertSee('Projects')
            ->assertSee('Project details')
            ->assertSee('Timeline')
            ->assertSee('Status and availability')
            ->assertSee('Project image')
            ->assertSee('Continue to timeline')
            ->assertSee('Application deadline')
            ->assertSee('MMK')
            ->assertSee('Active')
            ->assertSee('Inactive')
            ->assertDontSee('Pending')
            ->assertDontSee('Approved')
            ->assertDontSee('Rejected')
            ->assertDontSee('Archived');

        $user->markEmailAsVerified();
        $this->get(route('role.dashboard', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('Project Management')
            ->assertSee(route('role.projects.create', ['roleSlug' => $roleSlug]), false);
    }

    public function test_public_home_shows_saved_active_projects_to_guests_and_users_only(): void
    {
        Storage::fake('private');

        [$admin] = $this->projectManager();
        [$active, $inactive] = $this->statusItems();
        $activeCategory = $this->category($admin, $active, 'Public category');
        $inactiveCategory = $this->category($admin, $inactive, 'Hidden category');
        $categoryCover = UploadedFile::fake()->image('user-category.png');
        $categoryCoverPath = $categoryCover->store('uploads', 'private');
        $activeCategory->media()->create([
            'url' => $categoryCoverPath,
            'original_filename' => $categoryCover->getClientOriginalName(),
            'mime_type' => $categoryCover->getMimeType(),
            'size' => $categoryCover->getSize(),
            'uploaded_at' => now(),
        ]);

        foreach (range(1, 3) as $number) {
            $olderProject = Project::query()->create($this->projectData($admin, $activeCategory, $active, $active));
            $olderProject->update(['name' => "Older public project {$number}"]);
        }

        $activeProject = Project::query()->create($this->projectData($admin, $activeCategory, $active, $active));
        $activeProject->update(['name' => 'Visible saved project']);
        $cover = UploadedFile::fake()->image('visible-project.png');
        $coverPath = $cover->store('uploads', 'private');
        $activeProject->media()->create([
            'url' => $coverPath,
            'original_filename' => $cover->getClientOriginalName(),
            'mime_type' => $cover->getMimeType(),
            'size' => $cover->getSize(),
            'uploaded_at' => now(),
        ]);
        $additionalImage = UploadedFile::fake()->image('visible-project-second.png');
        $additionalImagePath = $additionalImage->store('uploads', 'private');
        $activeProject->media()->create([
            'url' => $additionalImagePath,
            'original_filename' => $additionalImage->getClientOriginalName(),
            'mime_type' => $additionalImage->getMimeType(),
            'size' => $additionalImage->getSize(),
            'uploaded_at' => now(),
        ]);

        $inactiveProject = Project::query()->create($this->projectData($admin, $activeCategory, $inactive, $active));
        $inactiveProject->update(['name' => 'Inactive saved project']);

        $hiddenCategoryProject = Project::query()->create($this->projectData($admin, $inactiveCategory, $active, $active));
        $hiddenCategoryProject->update(['name' => 'Project in hidden category']);

        $closedProject = Project::query()->create($this->projectData($admin, $activeCategory, $active, $inactive));
        $closedProject->update(['name' => 'Closed public project']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('auto-rows-[220px]', false)
            ->assertSee('sm:auto-rows-[340px]', false)
            ->assertSee('lg:grid-cols-4', false)
            ->assertSee('Public category')
            ->assertSee('Visible saved project')
            ->assertSee('A project supporting local community needs.')
            ->assertSee('data:image/png;base64,', false)
            ->assertSee(route('public.projects.show', ['id' => $activeProject->id]), false)
            ->assertSee(route('public.projects.index'), false)
            ->assertSee('Meaningful financial support where it matters most.')
            ->assertSee('How It Works')
            ->assertSee('Donate Now')
            ->assertSee('Apply for Assistance')
            ->assertDontSee('Hidden category')
            ->assertDontSee('Inactive saved project')
            ->assertDontSee('Project in hidden category')
            ->assertDontSee('Older public project 1')
            ->assertDontSee($activeProject->project_code)
            ->assertDontSee('aria-label="Notifications"');

        $this->get(route('public.projects.index'))
            ->assertOk()
            ->assertSee('auto-rows-[220px]', false)
            ->assertSee('sm:auto-rows-[340px]', false)
            ->assertSee('Visible saved project')
            ->assertSee('Older public project 1')
            ->assertSee('A project supporting local community needs.')
            ->assertDontSee('Inactive saved project')
            ->assertDontSee('Project in hidden category');

        $this->get(route('public.projects.show', ['id' => $activeProject->id]))
            ->assertOk()
            ->assertSee('Visible saved project')
            ->assertSee('A project supporting local community needs.')
            ->assertSee('Donate')
            ->assertSee('Apply')
            ->assertSee('MMK 25,000.00')
            ->assertSee('aria-label="Next project photo"', false)
            ->assertSee('aria-label="Previous project photo"', false)
            ->assertSee('Show project photo', false)
            ->assertDontSee('visible-project.png')
            ->assertDontSee('visible-project-second.png');

        $this->get(route('public.projects.show', ['id' => $inactiveProject->id]))
            ->assertNotFound();

        $regularUser = User::factory()->create();
        $regularMemberRole = Role::query()->create([
            'name' => 'public-member',
            'guard_name' => 'web',
        ]);
        $regularMemberRole->givePermissionTo(
            collect([
                'donate',
                'view own donations',
                'submit assistance applications',
                'view own assistance applications',
                'view own payments',
            ])
                ->map(fn (string $name) => Permission::query()->firstOrCreate([
                    'name' => $name,
                    'guard_name' => 'web',
                ]))
        );
        $regularUser->assignRole($regularMemberRole);

        $memberHome = $this->actingAs($regularUser)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Visible saved project')
            ->assertSee('Meaningful financial support where it matters most.')
            ->assertSee('Donate Now')
            ->assertSee('My Donations')
            ->assertSee('aria-label="Notifications"', false)
            ->assertDontSee('View Profile')
            ->assertDontSee('Inactive saved project');

        $ctaStart = strpos($memberHome->getContent(), '<section id="cta-banner"');
        $this->assertNotFalse($ctaStart);
        $ctaMarkup = explode('</section>', substr($memberHome->getContent(), $ctaStart), 2)[0];
        $this->assertSame(2, substr_count($ctaMarkup, 'href="'.route('public.projects.index').'"'));
        $this->assertStringNotContainsString('href="'.route('register').'"', $ctaMarkup);

        $this->actingAs($regularUser)
            ->get(route('user.home'))
            ->assertOk()
            ->assertSee('Visible saved project')
            ->assertSee('data:image/png;base64,', false);

        $adminRole = Role::query()->create([
            'name' => 'public-home-admin',
            'guard_name' => 'web',
        ]);
        $adminRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'access-admin-dashboard',
            'guard_name' => 'web',
        ]));
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertRedirect(route('role.dashboard', [
                'roleSlug' => AdminDashboardAccess::slugFor($adminRole),
            ]));
    }

    public function test_project_index_cards_link_apply_when_funds_remain_even_after_the_deadline(): void
    {
        [$admin] = $this->projectManager();
        [$active] = $this->statusItems();
        $category = $this->category($admin, $active, 'Education');

        $openProject = Project::query()->create(
            $this->projectData($admin, $category, $active, $active)
        );
        $openProject->update([
            'name' => 'Open application project',
            'application_start_date' => today()->subDay(),
            'application_deadline' => today()->addDay(),
        ]);

        $closedProject = Project::query()->create(
            $this->projectData($admin, $category, $active, $active)
        );
        $closedProject->update([
            'name' => 'Closed application project',
            'application_start_date' => today()->subDays(10),
            'application_deadline' => today()->subDay(),
        ]);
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
        $this->recordVerifiedProjectDonation($openProject, $receivedStatus, 2);
        $this->recordVerifiedProjectDonation($closedProject, $receivedStatus, 3);

        $currencyCategory = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'currency'],
            ['name' => 'Currency', 'is_active' => true]
        );
        MasterDataItem::query()->updateOrCreate(
            ['master_data_category_id' => $currencyCategory->id, 'key' => 'mmk'],
            ['value' => 'MMK', 'label' => 'Myanmar Kyat', 'is_active' => true]
        );

        $applicationUrl = route('financial-assistance-applications.create', [
            'project' => $openProject,
        ]);
        $closedApplicationUrl = route('financial-assistance-applications.create', [
            'project' => $closedProject,
        ]);

        $this->get(route('public.projects.index'))
            ->assertOk()
            ->assertSee('auto-rows-[220px]', false)
            ->assertSee('sm:auto-rows-[340px]', false)
            ->assertSee('Donate')
            ->assertSee('Apply')
            ->assertSee('disabled', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('Sign in to donate')
            ->assertSee('href="'.$applicationUrl.'"', false)
            ->assertSee('href="'.$closedApplicationUrl.'"', false)
            ->assertDontSee('Applications are closed')
            ->assertDontSee('Donations: Open')
            ->assertDontSee('Applications: Open')
            ->assertDontSee('Applications: Closed');

        $this->get($applicationUrl)
            ->assertRedirect(route('login'));

        $applicant = User::factory()->create();
        $applicantRole = Role::query()->firstOrCreate([
            'name' => 'assistance-applicant',
            'guard_name' => 'web',
        ]);
        $applicantRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'submit assistance applications',
            'guard_name' => 'web',
        ]));
        $applicant->assignRole($applicantRole);

        $this->actingAs($applicant)
            ->get($applicationUrl)
            ->assertOk()
            ->assertSee('Request financial assistance')
            ->assertSee($openProject->name);

        $this->actingAs($applicant)
            ->get($closedApplicationUrl)
            ->assertOk()
            ->assertSee('Request financial assistance')
            ->assertSee($closedProject->name);

    }

    public function test_public_project_index_paginates_and_preserves_category_filter(): void
    {
        [$admin] = $this->projectManager();
        [$active] = $this->statusItems();
        $category = $this->category($admin, $active, 'Education');

        foreach (range(1, 10) as $number) {
            $project = Project::query()->create(
                $this->projectData($admin, $category, $active, $active)
            );
            $project->update(['name' => "Pagination project {$number}"]);
        }

        $this->get(route('public.projects.index', ['category' => $category->id]))
            ->assertOk()
            ->assertSee('Pagination project 10')
            ->assertSee('Pagination project 3')
            ->assertDontSee('Pagination project 2')
            ->assertSee('of 10 projects')
            ->assertSee('category='.$category->id, false)
            ->assertSee('page=2', false);

        $this->get(route('public.projects.index', [
            'category' => $category->id,
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSee('Pagination project 2')
            ->assertSee('Pagination project 1')
            ->assertDontSee('Pagination project 3');
    }

    public function test_public_project_cards_show_reusable_donation_form_to_donors(): void
    {
        [$admin] = $this->projectManager();
        [$active] = $this->statusItems();
        $category = $this->category($admin, $active, 'Education');
        $project = Project::query()->create(
            $this->projectData($admin, $category, $active, $active)
        );

        $currencyCategory = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'currency'],
            ['name' => 'Currency', 'is_active' => true]
        );
        MasterDataItem::query()->updateOrCreate(
            ['master_data_category_id' => $currencyCategory->id, 'key' => 'mmk'],
            ['value' => 'MMK', 'label' => 'Myanmar Kyat', 'is_active' => true]
        );

        $donor = User::factory()->create();
        $donorRole = Role::query()->firstOrCreate([
            'name' => 'donor',
            'guard_name' => 'web',
        ]);
        $donorRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'donate',
            'guard_name' => 'web',
        ]));
        $donor->assignRole($donorRole);

        config([
            'donations.payment_details.kpay' => [
                'account_name' => 'KPay Demo',
                'phone' => '09123456789',
                'qr_image' => 'donation-payment-qr.png',
            ],
            'donations.payment_details.wavepay' => [
                'account_name' => 'WavePay Demo',
                'phone' => '09876543210',
                'qr_image' => 'donation-payment-qr.png',
            ],
            'donations.payment_details.bank_transfer' => [
                'bank_name' => 'Demo Bank',
                'account_holder' => 'Demo Holder',
                'account_number' => '1234567890',
                'branch' => 'Central',
            ],
            'donations.cash_instructions' => 'Arrange a cash handover with the project administrator.',
        ]);
        $this->actingAs($donor)
            ->get(route('public.projects.index'))
            ->assertOk()
            ->assertSee(route('donations.pledge', $project), false)
            ->assertSee('Donation amount')
            ->assertSee('General Support Allocation (%)')
            ->assertSee('generalSupportPercentage: 10', false)
            ->assertSee('allocationPreview()', false)
            ->assertSee('General Support is part of your donation, not an additional payment.');

        app(GeneralSupportSettings::class)->updateAllocationPercentage(25);
        $this->get(route('public.projects.index'))
            ->assertOk()
            ->assertSee('generalSupportPercentage: 25', false)
            ->assertSee('General Support Allocation (%)')
            ->assertSee('General Support is part of your donation, not an additional payment.')
            ->assertSee('allocationPreview()', false)
            ->assertSee("paymentMethod === 'kpay'", false)
            ->assertSee("paymentMethod === 'wavepay'", false)
            ->assertSee("paymentMethod === 'bank_transfer'", false)
            ->assertSee("paymentMethod === 'cash'", false)
            ->assertSee('KPay Demo')
            ->assertSee('WavePay Demo')
            ->assertSee('Demo Bank')
            ->assertSee('Demo Holder')
            ->assertSee('1234567890')
            ->assertSee('Central')
            ->assertSee('Arrange a cash handover with the project administrator.')
            ->assertSee('Copy')
            ->assertSee('navigator.clipboard.writeText', false)
            ->assertSee('Payment screenshot')
            ->assertSee('alt="KPay payment QR code"', false)
            ->assertSee('alt="WavePay payment QR code"', false)
            ->assertSee(asset('donation-payment-qr.png'), false)
            ->assertDontSee('Give once')
            ->assertDontSee('Monthly');

        foreach ([9, 101, '10.5'] as $invalidPercentage) {
            $this->from(route('public.projects.index'))
                ->post(route('donations.pledge', $project), [
                    'amount' => 1000,
                    'general_support_percentage' => $invalidPercentage,
                    'payment_method' => 'cash',
                ])
                ->assertRedirect(route('public.projects.index'))
                ->assertSessionHasErrors('general_support_percentage');
        }
    }

    public function test_pending_donation_uses_donors_selected_percentage_after_default_changes(): void
    {
        [$admin, $roleSlug, $project, $donor] = $this->donationVerificationFixture();

        $settings = app(GeneralSupportSettings::class);
        $settings->updateAllocationPercentage(10);
        $this->actingAs($donor)
            ->post(route('donations.pledge', $project), [
                'amount' => 10000,
                'general_support_percentage' => 10,
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('donations.mine'));

        $payment = DonationPayment::query()
            ->whereHas('donation', static fn ($donation) => $donation->where('user_id', $donor->getKey()))
            ->firstOrFail();
        $this->assertSame(10, $payment->selected_general_support_percentage);
        $this->assertNull($payment->general_support_percentage);
        $this->assertNull($payment->general_support_amount);
        $this->assertNull($payment->project_fund_amount);

        $settings->updateAllocationPercentage(20);

        $this->actingAs($donor)
            ->get(route('donations.show', $payment->donation_id))
            ->assertOk()
            ->assertSee('Estimated allocation')
            ->assertSee('Project Fund — 90%')
            ->assertSee('General Support — 10%')
            ->assertSee('MMK 9,000.00')
            ->assertSee('MMK 1,000.00');

        $this->actingAs($admin)
            ->patch(route('role.donations.payments.verify', [
                'roleSlug' => $roleSlug,
                'payment' => $payment,
            ]))
            ->assertRedirect();

        $verifiedPayment = $payment->fresh();
        $this->assertSame(10, $verifiedPayment->general_support_percentage);
        $this->assertSame('1000.00', $verifiedPayment->general_support_amount);
        $this->assertSame('9000.00', $verifiedPayment->project_fund_amount);
        $this->assertSame(
            $this->moneyCents('10000.00'),
            $this->moneyCents((string) $verifiedPayment->general_support_amount)
                + $this->moneyCents((string) $verifiedPayment->project_fund_amount)
        );
        $this->actingAs($donor)
            ->get(route('donations.show', $payment->donation_id))
            ->assertOk()
            ->assertSee('Verified allocation')
            ->assertSee('Project Fund — 90%')
            ->assertSee('General Support — 10%')
            ->assertSee('MMK 9,000.00')
            ->assertSee('MMK 1,000.00');
    }

    public function test_legacy_pending_donation_uses_current_default_when_selected_percentage_is_null(): void
    {
        [$admin, $roleSlug, $project, $donor] = $this->donationVerificationFixture();
        $settings = app(GeneralSupportSettings::class);
        $settings->updateAllocationPercentage(20);

        $pendingStatusId = MasterDataItem::query()
            ->where('key', 'pending')
            ->whereHas('category', static fn ($category) => $category->where('key', 'payment-status'))
            ->firstOrFail()
            ->getKey();
        $awaitingCollectionStatusId = MasterDataItem::query()
            ->where('key', 'awaiting_collection')
            ->whereHas('category', static fn ($category) => $category->where('key', 'payment-status'))
            ->firstOrFail()
            ->getKey();
        $donation = Donation::query()->create([
            'user_id' => $donor->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '10000.00',
            'status_id' => $pendingStatusId,
            'donated_at' => now(),
        ]);
        $payment = DonationPayment::query()->create([
            'donation_id' => $donation->getKey(),
            'amount' => '10000.00',
            'selected_general_support_percentage' => null,
            'method' => DonationPayment::METHOD_CASH,
            'status_id' => $awaitingCollectionStatusId,
        ]);

        $this->assertNull($payment->selected_general_support_percentage);
        $this->assertNull($payment->general_support_percentage);
        $this->assertNull($payment->general_support_amount);
        $this->assertNull($payment->project_fund_amount);

        $this->actingAs($admin)
            ->patch(route('role.donations.payments.verify', [
                'roleSlug' => $roleSlug,
                'payment' => $payment,
            ]))
            ->assertRedirect();

        $verifiedPayment = $payment->fresh()->load('status');
        $this->assertSame('received', $verifiedPayment->status?->key);
        $this->assertSame(20, $verifiedPayment->general_support_percentage);
        $this->assertSame('2000.00', $verifiedPayment->general_support_amount);
        $this->assertSame('8000.00', $verifiedPayment->project_fund_amount);
        $this->assertSame(
            $this->moneyCents('10000.00'),
            $this->moneyCents((string) $verifiedPayment->general_support_amount)
                + $this->moneyCents((string) $verifiedPayment->project_fund_amount)
        );
    }

    public function test_donation_review_rejection_resubmission_and_cash_collection_are_recorded(): void
    {
        Storage::fake('private');
        $this->seed(MessageSeeder::class);

        [$admin, $roleSlug] = $this->projectManager();
        $verifierRole = $admin->roles()->firstOrFail();
        $verifierRole->update(['name' => 'fund-manager']);
        $roleSlug = 'fund-manager';
        $admin->roles()->firstOrFail()->givePermissionTo(
            collect([
                'view donations',
                'manage donations',
                'view payments',
                'verify payments',
            ])
                ->map(fn (string $name) => Permission::query()->firstOrCreate([
                    'name' => $name,
                    'guard_name' => 'web',
                ]))
        );

        [$active] = $this->statusItems();
        $category = $this->category($admin, $active, 'Education');
        $project = Project::query()->create(
            $this->projectData($admin, $category, $active, $active)
        );
        $project->update([
            'start_date' => today()->subDay()->toDateString(),
            'end_date' => today()->addDay()->toDateString(),
            'application_start_date' => today()->subDay()->toDateString(),
            'application_deadline' => today()->addDay()->toDateString(),
        ]);

        $paymentStatuses = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'payment-status'],
            ['name' => 'Payment Status', 'is_active' => true]
        );
        foreach ([
            'pending' => 'Pending',
            'received' => 'Received',
            'rejected' => 'Rejected',
            'submitted' => 'Awaiting admin review',
            'awaiting_collection' => 'Awaiting cash collection',
        ] as $key => $label) {
            MasterDataItem::query()->firstOrCreate(
                ['master_data_category_id' => $paymentStatuses->id, 'key' => $key],
                ['value' => $label, 'label' => $label, 'is_active' => true]
            );
        }
        $currencyCategory = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'currency'],
            ['name' => 'Currency', 'is_active' => true]
        );
        MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $currencyCategory->id, 'key' => 'mmk'],
            ['value' => 'MMK', 'label' => 'Myanmar Kyat', 'is_active' => true]
        );

        $donor = User::factory()->create();
        $donorRole = Role::query()->firstOrCreate([
            'name' => 'donor',
            'guard_name' => 'web',
        ]);
        $donorRole->givePermissionTo(
            collect(['donate', 'view own donations', 'submit assistance applications'])
                ->map(fn (string $name) => Permission::query()->firstOrCreate([
                    'name' => $name,
                    'guard_name' => 'web',
                ]))
        );
        $donor->assignRole($donorRole);

        $this->actingAs($donor)
            ->post(route('donations.pledge', $project), [
                'amount' => 35000,
                'general_support_percentage' => 10,
                'payment_method' => 'kpay',
                'transaction_reference' => 'KP-TEST-123',
                'payment_screenshot' => UploadedFile::fake()->image('kpay-proof.png'),
            ])
            ->assertRedirect(route('donations.mine'))
            ->assertSessionHas('status');

        $submissionNotification = $admin->notifications()->firstOrFail();
        $this->assertSame('donation_payment.submitted', $submissionNotification->data['event']);
        $this->assertSame(
            route('role.donations.payments.verification', ['roleSlug' => $roleSlug]),
            $submissionNotification->data['action_url']
        );
        $this->assertStringNotContainsString('kpay-proof.png', json_encode($submissionNotification->data));
        $this->assertStringNotContainsString($donor->email, json_encode($submissionNotification->data));

        $donation = Donation::query()
            ->where('user_id', $donor->getKey())
            ->with('status', 'payments.status', 'payments.media')
            ->firstOrFail();
        $firstPayment = $donation->payments->firstOrFail();
        $receivedStatus = MasterDataItem::query()
            ->where('master_data_category_id', $paymentStatuses->id)
            ->where('key', 'received')
            ->firstOrFail();
        $goalDonation = Donation::query()->create([
            'user_id' => User::factory()->create()->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '25000.00',
            'status_id' => $receivedStatus->getKey(),
            'donated_at' => now(),
            'confirmed_at' => now(),
        ]);
        DonationPayment::query()->create([
            'donation_id' => $goalDonation->getKey(),
            'amount' => '25000.00',
            'method' => 'cash',
            'status_id' => $receivedStatus->getKey(),
            'verified_at' => now(),
        ]);
        $this->assertTrue(app(ProjectFundTotals::class)->targetReached($project));

        $this->actingAs($donor)
            ->get(route('public.projects.index'))
            ->assertOk()
            ->assertSee('This project has reached its fundraising target. New donations are closed.')
            ->assertSee('Apply');
        $this->get(route('public.projects.show', ['id' => $project->getKey()]))
            ->assertOk()
            ->assertSee('This project has reached its fundraising target. New donations are closed.')
            ->assertSee('Apply for Assistance');
        $this->get(route('donations.create', $project))
            ->assertOk()
            ->assertSee('This project has reached its fundraising target. New donations are closed.');
        $this->from(route('public.projects.show', ['id' => $project->getKey()]))
            ->post(route('donations.pledge', $project), [
                'amount' => 1000,
                'general_support_percentage' => 10,
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('public.projects.show', ['id' => $project->getKey()]))
            ->assertSessionHasErrors('project');
        $this->assertSame(2, Donation::query()->where('project_id', $project->getKey())->count());

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $donor->getKey(),
            'action' => 'Created',
            'module' => 'Donation',
            'subject_type' => $donation->getMorphClass(),
            'subject_id' => $donation->getKey(),
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $donor->getKey(),
            'action' => 'Submitted',
            'module' => 'Donation Payment',
            'subject_type' => $firstPayment->getMorphClass(),
            'subject_id' => $firstPayment->getKey(),
        ]);
        $this->assertSame('pending', $donation->status?->key);
        $this->assertSame('submitted', $firstPayment->status?->key);
        $this->assertSame('KP-TEST-123', $firstPayment->transaction_reference);
        Storage::disk('private')->assertExists($firstPayment->media->first()->url);
        $originalProofPath = $firstPayment->media->first()->url;
        $this->actingAs($donor)
            ->get(route('donations.mine'))
            ->assertOk()
            ->assertSee('My donations')
            ->assertSee('href="'.route('public.projects.index').'"', false)
            ->assertSee('Donation history')
            ->assertSee('KPay')
            ->assertSee('Awaiting admin review')
            ->assertSee('View details')
            ->assertSee('href="'.route('donations.show', $donation).'"', false);
        $this->get(route('donations.show', $donation))
            ->assertOk()
            ->assertSee('Donation details')
            ->assertSee($donation->donation_code)
            ->assertSee('Payment history')
            ->assertSee('KPay');
        $this->actingAs(User::factory()->create())
            ->get(route('donations.show', $donation))
            ->assertForbidden();
        $this->actingAs($donor);
        $this->get(route('donations.certificate', $donation))
            ->assertNotFound();
        $this->get(route('donations.certificate.view', $donation))
            ->assertNotFound();
        $this->assertDatabaseCount('donation_certificates', 0);

        $detailUrl = route('role.donations.show', [
            'roleSlug' => $roleSlug,
            'id' => $donation->id,
        ]);
        $reviewUrl = route('role.donations.payments.review', [
            'roleSlug' => $roleSlug,
            'payment' => $firstPayment->id,
        ]);
        $this->actingAs($admin)
            ->get(route('role.donations.payments.verification', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('Payment Verification')
            ->assertSee('PAY-'.$firstPayment->id);
        $this->get($reviewUrl)
            ->assertOk()
            ->assertSee('Payment review')
            ->assertSee('h-40 w-40 object-contain', false)
            ->assertSee('Verify Payment')
            ->assertSee('Reject Payment');
        $this->actingAs($admin)
            ->get(route('role.donations.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('Donation Records')
            ->assertSee($project->project_code)
            ->assertSee('View Details');

        $this->actingAs($admin)
            ->get($detailUrl)
            ->assertOk()
            ->assertSee('aria-label="Back to donations"', false)
            ->assertSee('href="'.route('role.donations.index', ['roleSlug' => $roleSlug]).'"', false)
            ->assertSee($donation->donation_code)
            ->assertSee('KP-TEST-123')
            ->assertSee('Payment attempts')
            ->assertDontSee('Testing workflow only')
            ->assertSee('Open payment review')
            ->assertDontSee('Verify Payment')
            ->assertDontSee('Reject Payment');

        $this->from($reviewUrl)
            ->patch(route('role.donations.payments.reject', [
                'roleSlug' => $roleSlug,
                'payment' => $firstPayment,
            ]))
            ->assertRedirect($reviewUrl)
            ->assertSessionHasErrors('review_note');

        $rejectionNote = 'Please provide a matching transaction reference.';
        $this->from($reviewUrl)
            ->patch(route('role.donations.payments.reject', [
                'roleSlug' => $roleSlug,
                'payment' => $firstPayment,
            ]), ['review_note' => $rejectionNote])
            ->assertRedirect($reviewUrl);

        $donation->refresh()->load('status', 'payments.status');
        $this->assertSame('pending', $donation->status?->key);
        $this->assertSame('rejected', $donation->payments->firstOrFail()->status?->key);
        $this->assertNull($donation->payments->firstOrFail()->general_support_percentage);
        $this->assertNull($donation->payments->firstOrFail()->general_support_amount);
        $this->assertNull($donation->payments->firstOrFail()->project_fund_amount);
        $this->assertSame($admin->id, $donation->reviewed_by);
        $this->assertNotNull($donation->reviewed_at);
        $this->assertSame($rejectionNote, $donation->review_note);
        $this->assertDatabaseHas('donation_reviews', [
            'donation_id' => $donation->id,
            'decision' => 'rejected',
            'reviewed_by' => $admin->id,
            'review_note' => $rejectionNote,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->getKey(),
            'action' => 'Rejected',
            'module' => 'Donation Payment',
            'subject_type' => $firstPayment->getMorphClass(),
            'subject_id' => $firstPayment->getKey(),
        ]);
        $rejectionNotification = $donor->notifications()->firstOrFail();
        $this->assertSame('Donation payment rejected', $rejectionNotification->data['title']);
        $this->assertSame('donation_payment.rejected', $rejectionNotification->data['event']);
        $this->assertStringNotContainsString(
            $rejectionNote,
            json_encode($rejectionNotification->data)
        );
        $this->assertSame(route('donations.mine'), $rejectionNotification->data['action_url']);

        $this->actingAs($donor)
            ->get(route('donations.mine'))
            ->assertOk()
            ->assertSee('Rejected')
            ->assertSee('View details')
            ->assertDontSee($rejectionNote);
        $this->get(route('donations.show', $donation))
            ->assertOk()
            ->assertSee('Review updates')
            ->assertSee($rejectionNote);
        $this->get(route('donations.certificate', $donation))
            ->assertNotFound();
        $this->get(route('donations.certificate.view', $donation))
            ->assertNotFound();

        $this->get(route('donations.resubmit.create', $donation))
            ->assertOk()
            ->assertSee($rejectionNote)
            ->assertSee('Update and resubmit');

        $this->post(route('donations.resubmit', $donation), [
            'amount' => 35000,
            'general_support_percentage' => 10,
            'payment_method' => 'wavepay',
            'transaction_reference' => 'WP-TEST-456',
            'payment_screenshot' => UploadedFile::fake()->image('wavepay-proof.png'),
        ])
            ->assertRedirect(route('donations.mine'))
            ->assertSessionHas('status');
        $this->assertSame(2, Donation::query()->where('project_id', $project->getKey())->count());
        $resubmissionNotifications = $admin->notifications()
            ->where('data->event', 'donation_payment.submitted')
            ->get();
        $this->assertCount(2, $resubmissionNotifications);

        $donation->refresh()->load('status', 'payments.status', 'payments.media');
        $latestPayment = $donation->payments->sortByDesc('id')->firstOrFail();
        $this->assertSame('pending', $donation->status?->key);
        $this->assertSame('submitted', $latestPayment->status?->key);
        $this->assertSame(10, $latestPayment->selected_general_support_percentage);
        $this->assertSame('WP-TEST-456', $latestPayment->transaction_reference);
        $this->assertCount(2, $donation->payments);
        $this->assertCount(1, $latestPayment->media);
        Storage::disk('private')->assertExists($originalProofPath);
        Storage::disk('private')->assertExists($latestPayment->media->first()->url);
        $this->assertNull($donation->reviewed_by);
        $this->assertNull($donation->reviewed_at);
        $this->assertNull($donation->review_note);
        $this->assertSame(1, $donation->reviews()->count());
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $donor->getKey(),
            'action' => 'Updated',
            'module' => 'Donation',
            'subject_type' => $donation->getMorphClass(),
            'subject_id' => $donation->getKey(),
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $donor->getKey(),
            'action' => 'Submitted',
            'module' => 'Donation Payment',
            'subject_type' => $latestPayment->getMorphClass(),
            'subject_id' => $latestPayment->getKey(),
        ]);
        $this->actingAs($donor)
            ->get(route('donations.mine'))
            ->assertOk()
            ->assertSee('View details')
            ->assertDontSee($rejectionNote);
        $this->get(route('donations.show', $donation))
            ->assertOk()
            ->assertSee($rejectionNote);

        $approvalNote = 'Full payment matched and verified.';
        DB::table('donation_payments')
            ->where('id', $latestPayment->id)
            ->update(['amount' => 34999.99]);
        $this->actingAs($admin)
            ->patch(route('role.donations.payments.verify', [
                'roleSlug' => $roleSlug,
                'payment' => $latestPayment,
            ]), ['review_note' => $approvalNote])
            ->assertSessionHasErrors('payment');
        $this->assertNull($latestPayment->fresh()->general_support_percentage);
        $this->assertNull($latestPayment->fresh()->general_support_amount);
        $this->assertNull($latestPayment->fresh()->project_fund_amount);
        $this->assertSame('pending', $donation->fresh()->status?->key);
        $this->assertDatabaseCount('donation_certificates', 0);
        DB::table('donation_payments')
            ->where('id', $latestPayment->id)
            ->update(['amount' => 35000]);

        $activityLogs = \Mockery::mock(ActivityLogInterface::class);
        $activityLogs->shouldReceive('append')
            ->once()
            ->andThrow(new RuntimeException('Activity log write failed.'));
        $this->app->instance(ActivityLogInterface::class, $activityLogs);
        $this->app->forgetInstance(ActivityLogService::class);

        try {
            app(Donations::class)->verifyPayment($latestPayment->getKey(), $admin, $approvalNote);
            $this->fail('The failed activity log write should abort payment verification.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Activity log write failed.', $exception->getMessage());
        }

        $this->assertSame('pending', $donation->fresh()->status?->key);
        $this->assertSame('submitted', $latestPayment->fresh()->status?->key);
        $this->assertNull($latestPayment->fresh()->general_support_percentage);
        $this->assertNull($latestPayment->fresh()->general_support_amount);
        $this->assertNull($latestPayment->fresh()->project_fund_amount);
        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'Verified',
            'subject_type' => $latestPayment->getMorphClass(),
            'subject_id' => $latestPayment->getKey(),
        ]);
        $this->assertDatabaseCount('donation_certificates', 0);
        $this->assertSame(1, $donor->notifications()->count());
        $this->app->bind(ActivityLogInterface::class, ActivityLogRepository::class);
        $this->app->forgetInstance(ActivityLogService::class);

        $this->actingAs($admin)
            ->patch(route('role.donations.payments.verify', [
                'roleSlug' => $roleSlug,
                'payment' => $latestPayment,
            ]), ['review_note' => $approvalNote])
            ->assertRedirect();

        $donation->refresh()->load('status', 'payments.status');
        $this->assertSame('received', $donation->status?->key);
        $this->assertSame('received', $latestPayment->fresh()->status?->key);
        $this->assertSame($admin->id, $donation->reviewed_by);
        $this->assertNotNull($donation->reviewed_at);
        $this->assertSame($approvalNote, $donation->review_note);
        $this->assertSame($admin->id, $latestPayment->fresh()->verified_by);
        $this->assertSame(10, $latestPayment->fresh()->general_support_percentage);
        $this->assertSame('3500.00', $latestPayment->fresh()->general_support_amount);
        $this->assertSame('31500.00', $latestPayment->fresh()->project_fund_amount);
        $this->assertSame(
            3500000,
            $this->moneyCents((string) $latestPayment->fresh()->general_support_amount)
                + $this->moneyCents((string) $latestPayment->fresh()->project_fund_amount)
        );
        $this->assertSame(2, $donation->reviews()->count());
        $verificationNotification = $donor->notifications()
            ->where('data->title', 'Donation payment verified')
            ->firstOrFail();
        $this->assertSame('donation_payment.verified', $verificationNotification->data['event']);
        $this->assertStringNotContainsString(
            $approvalNote,
            json_encode($verificationNotification->data)
        );
        $this->assertDatabaseHas('donation_reviews', [
            'donation_id' => $donation->id,
            'decision' => 'approved',
            'reviewed_by' => $admin->id,
            'review_note' => $approvalNote,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->getKey(),
            'action' => 'Verified',
            'module' => 'Donation Payment',
            'subject_type' => $latestPayment->getMorphClass(),
            'subject_id' => $latestPayment->getKey(),
        ]);
        $certificate = $donation->fresh()->certificate;
        $this->assertNotNull($certificate);
        $this->assertSame('35000.00', $certificate->amount);
        $this->assertSame($donor->name, $certificate->donor_name);
        $this->assertSame($project->name, $certificate->project_name);
        $this->assertSame($admin->name, $certificate->authorized_signer_name);
        $this->assertSame('Fund Manager', $certificate->authorized_signer_role);
        $this->assertSame($latestPayment->id, $certificate->donation_payment_id);
        $this->assertSame(DonationCertificateService::TEMPLATE_VERSION, $certificate->template_version);
        $certificatePayment = $latestPayment->fresh();
        $certificateHtml = view('pdf.donations.certificate', [
            'certificateNumber' => $certificate->certificate_number,
            'donorName' => $certificate->donor_name,
            'projectName' => $certificate->project_name,
            'amount' => $certificate->amount,
            'authorizedSignerName' => $certificate->authorized_signer_name,
            'authorizedSignerRole' => $certificate->authorized_signer_role,
            'issuedAt' => $certificate->issued_at,
            'allocation' => [
                'general_support_percentage' => $certificatePayment->general_support_percentage,
                'project_fund_percentage' => 100 - $certificatePayment->general_support_percentage,
                'general_support_amount' => $certificatePayment->general_support_amount,
                'project_fund_amount' => $certificatePayment->project_fund_amount,
            ],
        ])->render();
        $this->assertStringContainsString('Fund Manager', $certificateHtml);
        $this->assertStringContainsString('MMK 31,500.00 (90%)', $certificateHtml);
        $this->assertStringContainsString('MMK 3,500.00 (10%)', $certificateHtml);
        $this->assertStringNotContainsString('Local Administrator', $certificateHtml);
        $this->assertStringNotContainsString('Super Admin', $certificateHtml);
        $this->assertDatabaseCount('donation_certificates', 1);
        Storage::disk('private')->assertExists($certificate->file_path);
        $pdfContents = Storage::disk('private')->get($certificate->file_path);
        $this->assertStringStartsWith('%PDF-', $pdfContents);
        $this->assertStringContainsString('/MediaBox [0.000 0.000 841.890 595.280]', $pdfContents);
        preg_match_all('/\/Type\s*\/Page\b/', $pdfContents, $pageObjects, PREG_OFFSET_CAPTURE);
        $pageObjectDetails = array_map(
            static fn (array $match): string => substr($pdfContents, max(0, $match[1] - 30), 100),
            $pageObjects[0]
        );
        $this->assertCount(1, $pageObjects[0], implode("\n", $pageObjectDetails));
        $legacyCertificatePath = $certificate->file_path;
        $certificate->update(['template_version' => DonationCertificateService::TEMPLATE_VERSION - 1]);
        $this->actingAs($donor)
            ->get(route('donations.certificate.view', $donation))
            ->assertOk();
        $certificate = $donation->fresh()->certificate;
        $this->assertSame(DonationCertificateService::TEMPLATE_VERSION, $certificate->template_version);
        $this->assertSame('Fund Manager', $certificate->authorized_signer_role);
        $this->assertNotSame($legacyCertificatePath, $certificate->file_path);
        Storage::disk('private')->assertMissing($legacyCertificatePath);

        $legacyCertificatePath = $certificate->file_path;
        $certificate->update(['authorized_signer_role' => null]);
        $this->actingAs($donor)
            ->get(route('donations.certificate.view', $donation))
            ->assertOk();
        $certificate = $donation->fresh()->certificate;
        $this->assertSame('Fund Manager', $certificate->authorized_signer_role);
        $this->assertNotSame($legacyCertificatePath, $certificate->file_path);
        Storage::disk('private')->assertMissing($legacyCertificatePath);
        $certificatePath = $certificate->file_path;
        $certificateNumber = $certificate->certificate_number;
        $certificate->delete();
        Storage::disk('private')->delete($certificatePath);
        $this->artisan('donations:certificates:generate-missing', ['--dry-run' => true])
            ->expectsOutputToContain('1 previously approved donation(s) are eligible')
            ->assertExitCode(0);
        $this->artisan('donations:certificates:generate-missing')
            ->expectsOutputToContain("Generated {$certificateNumber}")
            ->assertExitCode(0);
        $certificate = $donation->fresh()->certificate;
        $this->assertNotNull($certificate);
        Storage::disk('private')->assertExists($certificate->file_path);
        $downloadName = 'Foundation_Certificate_'.$donation->donation_code.'.pdf';
        $this->actingAs($donor)
            ->get(route('donations.certificate', $donation))
            ->assertDownload($downloadName);
        $this->actingAs($donor)
            ->get(route('donations.certificate.view', $donation))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename='.$downloadName);
        $this->actingAs($admin)
            ->get(route('donations.certificate', $donation))
            ->assertDownload($downloadName);
        $this->actingAs($admin)
            ->get(route('donations.certificate.view', $donation))
            ->assertOk();
        $this->actingAs(User::factory()->create())
            ->get(route('donations.certificate', $donation))
            ->assertForbidden();
        $this->get(route('donations.certificate.view', $donation))
            ->assertForbidden();
        $this->actingAs($donor)
            ->get(route('donations.mine'))
            ->assertOk()
            ->assertDontSee('Download PDF')
            ->assertDontSee('href="'.route('donations.certificate', $donation).'"', false)
            ->assertSee('View details');
        $this->get(route('donations.show', $donation))
            ->assertOk()
            ->assertSee('Download PDF certificate')
            ->assertSeeInOrder(['Donation actions', 'Download PDF certificate'])
            ->assertSee('Donation allocation &amp; fund usage', false)
            ->assertSee('Project Fund — 90%')
            ->assertSee('General Support — 10%')
            ->assertSee('MMK 31,500.00')
            ->assertSee('MMK 3,500.00')
            ->assertSee('href="'.route('donations.certificate', $donation).'"', false);
        $this->assertSame(2, $donor->notifications()->count());
        $this->actingAs($donor)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Donation payment rejected')
            ->assertSee('Donation payment verified')
            ->assertDontSee($rejectionNote)
            ->assertDontSee($approvalNote);
        $this->actingAs($admin)
            ->patch(route('role.donations.payments.verify', [
                'roleSlug' => $roleSlug,
                'payment' => $latestPayment,
            ]))
            ->assertSessionHasErrors('payment');
        $this->assertSame(10, $latestPayment->fresh()->general_support_percentage);
        $this->assertSame('3500.00', $latestPayment->fresh()->general_support_amount);
        $this->assertSame('31500.00', $latestPayment->fresh()->project_fund_amount);
        try {
            app(DonationPaymentInterface::class)->recordAllocationSnapshot(
                (int) $latestPayment->getKey(),
                100,
                '35000.00',
                '0.00'
            );
            $this->fail('An existing allocation snapshot must not be overwritten.');
        } catch (ValidationException) {
            $this->assertSame(10, $latestPayment->fresh()->general_support_percentage);
            $this->assertSame('3500.00', $latestPayment->fresh()->general_support_amount);
            $this->assertSame('31500.00', $latestPayment->fresh()->project_fund_amount);
        }
        try {
            app(Donations::class)->rejectPayment($latestPayment->getKey(), $admin, 'Cannot reject verified payment.');
            $this->fail('A verified payment must not return to a rejected state.');
        } catch (ValidationException) {
            $this->assertSame(10, $latestPayment->fresh()->general_support_percentage);
            $this->assertSame('3500.00', $latestPayment->fresh()->general_support_amount);
            $this->assertSame('31500.00', $latestPayment->fresh()->project_fund_amount);
        }
        $this->assertDatabaseCount('donation_certificates', 1);

        $this->get($detailUrl)
            ->assertOk()
            ->assertSee('Review history')
            ->assertSee($rejectionNote)
            ->assertSee($approvalNote)
            ->assertSee('Received')
            ->assertDontSee('Verify full payment')
            ->assertDontSee('Reject this attempt');

        $project->update(['target_fund_amount' => '100000.00']);
        $this->actingAs($donor)
            ->post(route('donations.pledge', $project), [
                'amount' => 15000,
                'general_support_percentage' => 40,
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('donations.mine'))
            ->assertSessionHas('status', 'Donation and cash payment submitted. An administrator will confirm receipt.');

        $cashDonation = Donation::query()
            ->where('user_id', $donor->getKey())
            ->where('id', '!=', $donation->id)
            ->with('payments.status')
            ->firstOrFail();
        $cashPayment = $cashDonation->payments->firstOrFail();
        $this->assertSame('awaiting_collection', $cashPayment->status?->key);
        $this->assertSame(40, $cashPayment->selected_general_support_percentage);
        $this->assertNull($cashPayment->transaction_reference);

        $cashDetailUrl = route('role.donations.show', [
            'roleSlug' => $roleSlug,
            'id' => $cashDonation->id,
        ]);
        app(GeneralSupportSettings::class)->updateAllocationPercentage(100);
        $this->assertNull($cashPayment->fresh()->general_support_percentage);
        $this->actingAs($admin)
            ->from($cashDetailUrl)
            ->patch(route('role.donations.payments.verify', [
                'roleSlug' => $roleSlug,
                'payment' => $cashPayment,
            ]))
            ->assertRedirect($cashDetailUrl);

        $cashDonation->refresh()->load('status', 'payments.status');
        $this->assertSame('received', $cashDonation->status?->key);
        $this->assertSame('received', $cashPayment->fresh()->status?->key);
        $this->assertSame(40, $cashPayment->fresh()->general_support_percentage);
        $this->assertSame('6000.00', $cashPayment->fresh()->general_support_amount);
        $this->assertSame('9000.00', $cashPayment->fresh()->project_fund_amount);
        $this->assertSame(10, $latestPayment->fresh()->general_support_percentage);
        $this->assertSame('3500.00', $latestPayment->fresh()->general_support_amount);
        $cashCertificate = $cashDonation->fresh()->certificate;
        $this->assertNotNull($cashCertificate);
        $this->assertSame('15000.00', $cashCertificate->amount);
        Storage::disk('private')->assertExists($cashCertificate->file_path);
        $this->assertDatabaseCount('donation_certificates', 2);
        $activityData = DB::table('activity_logs')
            ->get(['description', 'properties'])
            ->toJson();
        foreach ([
            'KP-TEST-123',
            'WP-TEST-456',
            $rejectionNote,
            $approvalNote,
            $originalProofPath,
        ] as $sensitiveValue) {
            $this->assertStringNotContainsString($sensitiveValue, $activityData);
        }
    }

    private function donationVerificationFixture(): array
    {
        [$admin, $roleSlug] = $this->projectManager();
        $admin->roles()->firstOrFail()->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'verify payments',
            'guard_name' => 'web',
        ]));

        [$active] = $this->statusItems();
        $category = $this->category($admin, $active, 'Education');
        $project = Project::query()->create(
            $this->projectData($admin, $category, $active, $active)
        );
        $project->update([
            'start_date' => today()->subDay()->toDateString(),
            'end_date' => today()->addDay()->toDateString(),
        ]);

        $paymentStatuses = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'payment-status'],
            ['name' => 'Payment Status', 'is_active' => true]
        );
        foreach (['pending', 'submitted', 'received', 'awaiting_collection'] as $key) {
            MasterDataItem::query()->firstOrCreate(
                ['master_data_category_id' => $paymentStatuses->getKey(), 'key' => $key],
                ['value' => ucfirst($key), 'label' => ucfirst($key), 'is_active' => true]
            );
        }

        $donorRole = Role::query()->firstOrCreate(['name' => 'donor', 'guard_name' => 'web']);
        $donorRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'donate',
            'guard_name' => 'web',
        ]));
        $donor = User::factory()->create();
        $donor->assignRole($donorRole);

        return [$admin, $roleSlug, $project, $donor];
    }

    private function moneyCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function projectManager(): array
    {
        $role = Role::query()->create([
            'name' => 'project-manager',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo(
            collect([
                'view categories',
                'manage categories',
                'view projects',
                'manage projects',
                'access-admin-dashboard',
            ])
                ->map(fn (string $name) => Permission::query()->firstOrCreate([
                    'name' => $name,
                    'guard_name' => 'web',
                ]))
        );

        $user = User::factory()->create();
        $user->assignRole($role);

        return [$user, AdminDashboardAccess::slugFor($role)];
    }

    private function statusItems(): array
    {
        $category = MasterDataCategory::query()->create([
            'key' => 'project-status',
            'name' => 'Project Status',
            'is_active' => true,
        ]);

        return collect([
            ['key' => 'active', 'value' => 'Active'],
            ['key' => 'inactive', 'value' => 'Inactive'],
        ])->map(fn (array $status) => MasterDataItem::query()->create([
            'master_data_category_id' => $category->id,
            'key' => $status['key'],
            'value' => $status['value'],
            'label' => $status['value'],
            'is_active' => true,
        ]))->all();
    }

    private function categoryStatusItem(string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'category-status'],
            [
                'name' => 'Category Status',
                'is_active' => true,
            ]
        );

        return MasterDataItem::query()->firstOrCreate(
            [
                'master_data_category_id' => $category->id,
                'key' => $key,
            ],
            [
                'value' => ucfirst($key),
                'label' => ucfirst($key),
                'is_active' => true,
            ]
        );
    }

    private function category(User $user, MasterDataItem $status, string $name): Category
    {
        return Category::query()->create([
            'name' => $name,
            'description' => "{$name} description",
            'created_by' => $user->id,
            'status_id' => $this->categoryStatusItem($status->key)->id,
        ]);
    }

    private function projectData(
        User $user,
        Category $category,
        MasterDataItem $status,
        MasterDataItem $availability
    ): array {
        return [
            'category_id' => $category->id,
            'project_code' => 'PRJ-'.uniqid(),
            'name' => 'Community project',
            'description' => 'A project supporting local community needs.',
            'target_fund_amount' => '25000.00',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'application_start_date' => '2026-01-01',
            'application_deadline' => '2026-06-30',
            'status_id' => $status->id,
            'donation_availability_id' => $availability->id,
            'application_availability_id' => $availability->id,
            'created_by' => $user->id,
        ];
    }

    private function recordVerifiedProjectDonation(
        Project $project,
        MasterDataItem $receivedStatus,
        int $donationId
    ): void {
        $donation = Donation::query()->forceCreate([
            'id' => $donationId,
            'user_id' => User::factory()->create()->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '1000.00',
            'status_id' => $receivedStatus->getKey(),
            'donated_at' => now(),
        ]);

        DonationPayment::query()->create([
            'donation_id' => $donation->getKey(),
            'amount' => '1000.00',
            'method' => 'kpay',
            'status_id' => $receivedStatus->getKey(),
            'verified_at' => now(),
        ]);
    }
}
