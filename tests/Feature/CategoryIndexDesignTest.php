<?php

namespace Tests\Feature;

use App\Models\FinancialAssistanceApplication;
use App\Models\Category;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryIndexDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_index_shows_permission_aware_summary_and_csv_export(): void
    {
        $role = Role::query()->create([
            'name' => 'category-admin',
            'guard_name' => 'web',
        ]);
        $permissions = collect([
            'view categories',
            'manage categories',
            'view projects',
            'manage projects',
            'view funds',
            'review assistance applications',
        ])->map(static fn (string $name): Permission => Permission::query()->create([
            'name' => $name,
            'guard_name' => 'web',
        ]));
        $role->givePermissionTo($permissions);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        $activeCategory = Category::factory()->create([
            'name' => '=2+2',
            'description' => 'Education assistance.',
        ]);
        Category::factory()->inactive()->create([
            'name' => 'Archived Services',
        ]);
        $project = Project::factory()
            ->for($activeCategory)
            ->create(['name' => 'Education Scholarship']);

        $applicationStatusCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $approvedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $applicationStatusCategory->getKey(),
            'key' => 'approved',
            'value' => 'Approved',
            'label' => 'Approved',
            'is_active' => true,
        ]);
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $approvedStatus->getKey(),
            'requested_amount' => '650.00',
            'approved_amount' => '650.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '123 Example Street',
            'family_member_count' => 2,
            'reason' => 'Education support.',
        ]);
        $application->disbursement()->create(['disbursed_at' => now()]);

        $this->actingAs($admin)
            ->get(route('role.categories.index', ['roleSlug' => 'category-admin']))
            ->assertOk()
            ->assertSee('All Categories')
            ->assertSee('Active (1)')
            ->assertSee('Archived (1)')
            ->assertSee('Associated Projects')
            ->assertSee('Projects Linked')
            ->assertSee('Total Allocated Funds')
            ->assertSee('MMK 650.00')
            ->assertSee('New category')
            ->assertSee('Export Data')
            ->assertSee('Created On')
            ->assertSee('1 Project');

        $this->actingAs($admin)
            ->get(route('role.categories.index', [
                'roleSlug' => 'category-admin',
                'search' => (string) $activeCategory->getKey(),
            ]))
            ->assertOk()
            ->assertSee('=2+2')
            ->assertDontSee('Archived Services');

        $export = $this->actingAs($admin)
            ->get(route('role.categories.export', [
                'roleSlug' => 'category-admin',
                'search' => '=2+2',
            ]));

        $export->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $export->streamedContent();
        $this->assertStringContainsString("'=2+2", $csv);
        $this->assertStringNotContainsString('Archived Services', $csv);
    }
}
