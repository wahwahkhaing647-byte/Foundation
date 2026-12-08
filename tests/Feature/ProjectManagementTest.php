<?php
namespace Tests\Feature;

use App\Models\Category;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_list_supports_search_and_status_filter_and_blocks_delete_with_projects(): void
    {
        [$user, $roleSlug]   = $this->projectManager();
        [$active, $inactive] = $this->statusItems();
        $category            = $this->category($user, $active, 'Education');
        $otherCategory       = $this->category($user, $inactive, 'Health');

        $this->actingAs($user)
            ->get(route('role.categories.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('data-live-search', false)
            ->assertSee('data-live-input', false)
            ->assertSee('Education')
            ->assertSee('Health');

        $this->actingAs($user)
            ->get(route('role.categories.index', [
                'roleSlug'  => $roleSlug,
                'search'    => 'Education',
                'status_id' => $category->status_id,
            ]))
            ->assertOk()
            ->assertSee('Education')
            ->assertDontSee('Health');

        $this->actingAs($user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('role.categories.index', [
                'roleSlug' => $roleSlug,
                'search'   => 'H',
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
                'id'       => $category->id,
            ]))
            ->assertOk()
            ->assertSee('Edit category')
            ->assertSee($category->name);

        Project::query()->create($this->projectData($user, $category, $active, $inactive));

        $this->actingAs($user)
            ->get(route('role.categories.show', [
                'roleSlug' => $roleSlug,
                'id'       => $category->id,
            ]))
            ->assertOk()
            ->assertSee('Associated projects')
            ->assertSee('1');

        $this->from(route('role.categories.index', ['roleSlug' => $roleSlug]))
            ->delete(route('role.categories.destroy', [
                'roleSlug' => $roleSlug,
                'id'       => $category->id,
            ]))
            ->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $this->delete(route('role.categories.destroy', [
            'roleSlug' => $roleSlug,
            'id'       => $otherCategory->id,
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
                'id'       => $category->id,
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
                'id'       => $protectedCategory->id,
            ]))
            ->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $protectedCategory->id]);

        $this->delete(route('role.categories.destroy', [
            'roleSlug' => $roleSlug,
            'id'       => $category->id,
        ]))->assertRedirect(route('role.categories.index', ['roleSlug' => $roleSlug]));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_image_can_be_uploaded_and_replaced(): void
    {
        Storage::fake('private');

        [$user, $roleSlug] = $this->projectManager();
        [$active]          = $this->statusItems();

        $this->actingAs($user)
            ->get(route('role.categories.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('Category image');

        $this->post(route('role.categories.store', ['roleSlug' => $roleSlug]), [
            'name'        => 'Education',
            'description' => 'Education support projects.',
            'status_id'   => $this->categoryStatusItem('active')->id,
            'image'       => UploadedFile::fake()->image('category-cover.png'),
        ])->assertRedirect(route('role.categories.index', ['roleSlug' => $roleSlug]));

        $category      = Category::query()->where('name', 'Education')->firstOrFail();
        $this->assertSame($user->id, $category->created_by);
        $existingMedia = $category->media()->firstOrFail();
        $existingImageUrl = route('categories.image', [
            'id' => $category->id,
            'v'  => $existingMedia->cacheVersion(),
        ]);
        Storage::disk('private')->assertExists($existingMedia->url);

        $this->actingAs($user)
            ->get(route('role.categories.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee($category->created_at->format('M j, Y'))
            ->assertSee($existingImageUrl, false);

        $this->get(route('role.categories.edit', [
            'roleSlug' => $roleSlug,
            'id'       => $category->id,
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
            'id'       => $category->id,
        ]), [
            'name'        => $category->name,
            'description' => $category->description,
            'status_id'   => $this->categoryStatusItem('active')->id,
            'image'       => UploadedFile::fake()->image('replacement-cover.png'),
        ])->assertRedirect(route('role.categories.index', ['roleSlug' => $roleSlug]));

        $replacement = $category->fresh()->media()->firstOrFail();
        $this->assertNotSame($existingMedia->url, $replacement->url);
        $replacementImageUrl = route('categories.image', [
            'id' => $category->id,
            'v'  => $replacement->cacheVersion(),
        ]);
        $this->assertNotSame($existingImageUrl, $replacementImageUrl);
        $this->assertSame(1, $category->fresh()->media()->count());
        Storage::disk('private')->assertMissing($existingMedia->url);
        Storage::disk('private')->assertExists($replacement->url);

        $this->get(route('role.categories.edit', [
            'roleSlug' => $roleSlug,
            'id'       => $category->id,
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
        (new MasterDataCategorySeeder())->run();

        $generalStatus = MasterDataCategory::query()
            ->where('key', 'status')
            ->firstOrFail();
        $legacyStatuses = collect([
            ['key' => 'active', 'value' => 'Active'],
            ['key' => 'pending', 'value' => 'Pending'],
        ])->map(fn (array $status): MasterDataItem => MasterDataItem::query()->create([
            'master_data_category_id' => $generalStatus->id,
            'key'                     => $status['key'],
            'value'                   => $status['value'],
            'label'                   => $status['value'],
            'is_active'               => true,
        ]));
        $user = User::factory()->create();
        $activeCategory = Category::query()->create([
            'name'        => 'Active category',
            'created_by'  => $user->id,
            'status_id'   => $legacyStatuses[0]->id,
        ]);
        $pendingCategory = Category::query()->create([
            'name'        => 'Pending category',
            'created_by'  => $user->id,
            'status_id'   => $legacyStatuses[1]->id,
        ]);

        (new MasterDataItemSeeder())->run();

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
            'id'        => $activeCategory->id,
            'status_id' => MasterDataItem::query()
                ->where('master_data_category_id', $categoryStatus->id)
                ->where('key', 'active')
                ->value('id'),
        ]);
        $this->assertDatabaseHas('categories', [
            'id'        => $pendingCategory->id,
            'status_id' => MasterDataItem::query()
                ->where('master_data_category_id', $categoryStatus->id)
                ->where('key', 'inactive')
                ->value('id'),
        ]);
    }

    public function test_category_form_and_filter_use_only_category_status_items(): void
    {
        [$user, $roleSlug] = $this->projectManager();
        [$projectActive, $projectInactive, $projectPending] = $this->statusItems();
        $categoryActive = $this->categoryStatusItem('active');
        $categoryInactive = $this->categoryStatusItem('inactive');
        $activeCategory = $this->category($user, $projectActive, 'Education');
        $this->category($user, $projectInactive, 'Health');

        $this->actingAs($user)
            ->get(route('role.categories.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('value="'.$categoryActive->id.'"', false)
            ->assertSee('value="'.$categoryInactive->id.'"', false)
            ->assertDontSee('value="'.$projectPending->id.'"', false)
            ->assertDontSee('Pending');

        $this->actingAs($user)
            ->get(route('role.categories.index', [
                'roleSlug'  => $roleSlug,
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
            'name'        => 'Water',
            'description' => 'Water support',
            'created_by'  => $user->id,
            'status_id'   => $activeCategoryStatus->id,
        ]);
        Category::query()->create([
            'name'        => 'Inactive category',
            'description' => 'Not publicly visible',
            'created_by'  => $user->id,
            'status_id'   => $inactiveCategoryStatus->id,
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

        [$user, $roleSlug]   = $this->projectManager();
        [$active, $inactive] = $this->statusItems();
        $activeCategory      = $this->category($user, $active, 'Active category');
        $inactiveCategory    = $this->category($user, $inactive, 'Inactive category');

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

        $payload          = $this->projectData($user, $activeCategory, $active, $inactive);
        $requestedProjectCode = $payload['project_code'];
        $payload['image'] = UploadedFile::fake()->image('project-cover.png');
        $this->post(route('role.projects.store', ['roleSlug' => $roleSlug]), $payload)
            ->assertRedirect(route('role.projects.index', ['roleSlug' => $roleSlug]));

        $project      = Project::query()->where('name', $payload['name'])->firstOrFail();
        $this->assertNotSame($requestedProjectCode, $project->project_code);
        $this->assertNotEmpty($project->project_code);
        $projectImage = $project->media()->firstOrFail();
        Storage::disk('private')->assertExists($projectImage->url);
        $activeCategory->update(['status_id' => $this->categoryStatusItem('inactive')->id]);

        $this->actingAs($user)
            ->get(route('role.projects.edit', [
                'roleSlug' => $roleSlug,
                'id'       => $project->id,
            ]))
            ->assertOk()
            ->assertSee('existing assignment');

        $payload['name'] = 'Updated without changing category';
        $this->put(route('role.projects.update', [
            'roleSlug' => $roleSlug,
            'id'       => $project->id,
        ]), $payload)
            ->assertRedirect(route('role.projects.index', ['roleSlug' => $roleSlug]));

        $this->assertDatabaseHas('projects', [
            'id'          => $project->id,
            'category_id' => $activeCategory->id,
            'name'        => 'Updated without changing category',
        ]);

        $payload['category_id'] = $inactiveCategory->id;
        $this->from(route('role.projects.edit', [
            'roleSlug' => $roleSlug,
            'id'       => $project->id,
        ]))
            ->put(route('role.projects.update', [
                'roleSlug' => $roleSlug,
                'id'       => $project->id,
            ]), $payload)
            ->assertRedirect(route('role.projects.edit', [
                'roleSlug' => $roleSlug,
                'id'       => $project->id,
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

    public function test_project_list_filters_and_multistep_form_render(): void
    {
        [$user, $roleSlug]             = $this->projectManager();
        [$active, $inactive, $pending] = $this->statusItems();
        $category                      = $this->category($user, $active, 'Education');
        $project                       = Project::query()->create($this->projectData($user, $category, $pending, $active));

        $this->actingAs($user)
            ->get(route('role.projects.index', [
                'roleSlug'                    => $roleSlug,
                'search'                      => $project->project_code,
                'category_id'                 => $category->id,
                'status_id'                   => $pending->id,
                'donation_availability_id'    => $active->id,
                'application_availability_id' => $active->id,
            ]))
            ->assertOk()
            ->assertSee($project->project_code)
            ->assertSee('Donation')
            ->assertSee('Applications');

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
            ->assertSee('MMK');

        $this->get(route('role.dashboard', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('Project Management')
            ->assertSee(route('role.projects.create', ['roleSlug' => $roleSlug]), false);
    }

    public function test_public_home_shows_saved_active_projects_to_guests_and_users_only(): void
    {
        Storage::fake('private');

        [$admin]             = $this->projectManager();
        [$active, $inactive] = $this->statusItems();
        $activeCategory      = $this->category($admin, $active, 'Public category');
        $inactiveCategory    = $this->category($admin, $inactive, 'Hidden category');
        $categoryCover       = UploadedFile::fake()->image('user-category.png');
        $categoryCoverPath   = $categoryCover->store('uploads', 'private');
        $activeCategory->media()->create([
            'url'               => $categoryCoverPath,
            'original_filename' => $categoryCover->getClientOriginalName(),
            'mime_type'         => $categoryCover->getMimeType(),
            'size'              => $categoryCover->getSize(),
            'uploaded_at'       => now(),
        ]);

        foreach (range(1, 3) as $number) {
            $olderProject = Project::query()->create($this->projectData($admin, $activeCategory, $active, $active));
            $olderProject->update(['name' => "Older public project {$number}"]);
        }

        $activeProject = Project::query()->create($this->projectData($admin, $activeCategory, $active, $active));
        $activeProject->update(['name' => 'Visible saved project']);
        $cover     = UploadedFile::fake()->image('visible-project.png');
        $coverPath = $cover->store('uploads', 'private');
        $activeProject->media()->create([
            'url'               => $coverPath,
            'original_filename' => $cover->getClientOriginalName(),
            'mime_type'         => $cover->getMimeType(),
            'size'              => $cover->getSize(),
            'uploaded_at'       => now(),
        ]);

        $inactiveProject = Project::query()->create($this->projectData($admin, $activeCategory, $inactive, $active));
        $inactiveProject->update(['name' => 'Inactive saved project']);

        $hiddenCategoryProject = Project::query()->create($this->projectData($admin, $inactiveCategory, $active, $active));
        $hiddenCategoryProject->update(['name' => 'Project in hidden category']);

        $closedProject = Project::query()->create($this->projectData($admin, $activeCategory, $active, $inactive));
        $closedProject->update(['name' => 'Closed public project']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('h-[380px]', false)
            ->assertSee('Public category')
            ->assertSee('Visible saved project')
            ->assertSee('A project supporting local community needs.')
            ->assertSee(route('public.projects.cover', ['id' => $activeProject->id]), false)
            ->assertSee(route('public.projects.show', ['id' => $activeProject->id]), false)
            ->assertSee(route('public.projects.index'), false)
            ->assertSee('Apply or Donate')
            ->assertSee('Donate Now')
            ->assertDontSee('Hidden category')
            ->assertDontSee('Inactive saved project')
            ->assertDontSee('Project in hidden category')
            ->assertDontSee('Older public project 1')
            ->assertDontSee($activeProject->project_code)
            ->assertDontSee('aria-label="Notifications"');

        $this->get(route('public.projects.index'))
            ->assertOk()
            ->assertSee('h-[380px]', false)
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
            ->assertSee('MMK 25,000.00');

        $this->get(route('public.projects.cover', ['id' => $activeProject->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->get(route('public.projects.show', ['id' => $inactiveProject->id]))
            ->assertNotFound();

        $this->get(route('public.projects.cover', ['id' => $inactiveProject->id]))
            ->assertNotFound();

        $regularUser = User::factory()->create();
        $regularUser->assignRole(Role::query()->create([
            'name'       => 'public-member',
            'guard_name' => 'web',
        ]));

        $this->actingAs($regularUser)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Visible saved project')
            ->assertSee('Apply or Donate')
            ->assertSee('Donate Now')
            ->assertSee('History')
            ->assertSee('aria-label="Notifications"', false)
            ->assertDontSee('View Profile')
            ->assertDontSee('Inactive saved project');

        $this->actingAs($regularUser)
            ->get(route('user.home'))
            ->assertOk()
            ->assertSee('Visible saved project')
            ->assertSee(route('public.projects.cover', ['id' => $activeProject->id]), false);

        $adminRole = Role::query()->create([
            'name'       => 'public-home-admin',
            'guard_name' => 'web',
        ]);
        $adminRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name'       => 'access-admin-dashboard',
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

    public function test_project_index_cards_link_apply_to_the_project_and_hide_availability_labels(): void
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
            ->assertSee('auto-rows-[420px]', false)
            ->assertSee('Donate')
            ->assertSee('Apply')
            ->assertSee('disabled', false)
            ->assertSee('title="Donation checkout is not configured"', false)
            ->assertSee('href="'.$applicationUrl.'"', false)
            ->assertDontSee('href="'.$closedApplicationUrl.'"', false)
            ->assertSee('Applications are closed')
            ->assertDontSee('Donations: Open')
            ->assertDontSee('Applications: Open')
            ->assertDontSee('Applications: Closed');

        $this->get($applicationUrl)
            ->assertRedirect(route('login'));

        $applicant = User::factory()->create();
        $applicant->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'submit assistance applications',
            'guard_name' => 'web',
        ]));

        $this->actingAs($applicant)
            ->get($applicationUrl)
            ->assertOk()
            ->assertSee('Apply for '.$openProject->name);
    }

    private function projectManager(): array
    {
        $role = Role::query()->create([
            'name'       => 'project-manager',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo(
            collect(['view categories', 'manage categories', 'view projects', 'manage projects'])
                ->map(fn(string $name) => Permission::query()->firstOrCreate([
                    'name'       => $name,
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
            'key'       => 'project-status',
            'name'      => 'Project Status',
            'is_active' => true,
        ]);

        return collect([
            ['key' => 'active', 'value' => 'Active'],
            ['key' => 'inactive', 'value' => 'Inactive'],
            ['key' => 'pending', 'value' => 'Pending'],
        ])->map(fn(array $status) => MasterDataItem::query()->create([
            'master_data_category_id' => $category->id,
            'key'                     => $status['key'],
            'value'                   => $status['value'],
            'label'                   => $status['value'],
            'is_active'               => true,
        ]))->all();
    }

    private function categoryStatusItem(string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'category-status'],
            [
                'name'      => 'Category Status',
                'is_active' => true,
            ]
        );

        return MasterDataItem::query()->firstOrCreate(
            [
                'master_data_category_id' => $category->id,
                'key'                     => $key,
            ],
            [
                'value'     => ucfirst($key),
                'label'     => ucfirst($key),
                'is_active' => true,
            ]
        );
    }

    private function category(User $user, MasterDataItem $status, string $name): Category
    {
        return Category::query()->create([
            'name'        => $name,
            'description' => "{$name} description",
            'created_by' => $user->id,
            'status_id'  => $this->categoryStatusItem($status->key)->id,
        ]);
    }

    private function projectData(
        User $user,
        Category $category,
        MasterDataItem $status,
        MasterDataItem $availability
    ): array {
        return [
            'category_id'                 => $category->id,
            'project_code'                => 'PRJ-' . uniqid(),
            'name'                        => 'Community project',
            'description'                 => 'A project supporting local community needs.',
            'target_fund_amount'          => '25000.00',
            'start_date'                  => '2026-01-01',
            'end_date'                    => '2026-12-31',
            'application_start_date'      => '2026-01-01',
            'application_deadline'        => '2026-06-30',
            'status_id'                   => $status->id,
            'donation_availability_id'    => $availability->id,
            'application_availability_id' => $availability->id,
            'created_by'                  => $user->id,
        ];
    }
}
