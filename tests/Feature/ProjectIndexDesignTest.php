<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectIndexDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_index_shows_summary_filters_and_funding_columns(): void
    {
        $role = Role::query()->create([
            'name' => 'project-admin',
            'guard_name' => 'web',
        ]);
        $permissions = collect([
            'view projects',
            'manage projects',
            'view funds',
            'view project reports',
        ])->map(static fn (string $name): Permission => Permission::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]));
        $role->givePermissionTo($permissions);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        $category = Category::factory()->create(['name' => 'Education Assistance']);
        $activeProject = Project::factory()
            ->for($category)
            ->withStatus('active')
            ->create([
                'name' => 'Rural School Supplies Program',
                'project_code' => 'EDU-2026-101',
                'target_fund_amount' => '125000.00',
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
            ]);
        $pendingProject = Project::factory()
            ->for($category)
            ->withStatus('pending')
            ->create([
                'name' => 'First Generation Student Scholarships',
                'project_code' => 'EDU-2026-102',
                'target_fund_amount' => '75000.00',
                'start_date' => '2026-02-01',
                'end_date' => '2026-11-30',
            ]);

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
            'project_id' => $activeProject->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $approvedStatus->getKey(),
            'requested_amount' => '15000.00',
            'approved_amount' => '15000.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '123 Example Street',
            'family_member_count' => 2,
            'reason' => 'School supplies.',
        ]);
        $application->disbursement()->create(['disbursed_at' => now()]);

        $this->actingAs($admin)
            ->get(route('role.projects.index', ['roleSlug' => 'project-admin']))
            ->assertOk()
            ->assertSee('Total Projects')
            ->assertSee('1 Active / 1 Pending')
            ->assertSee('Total Funds Allocated')
            ->assertSee('MMK 200,000.00')
            ->assertSee('Total Assistance Disbursed')
            ->assertSee('MMK 15,000.00')
            ->assertSee('Pending Approval')
            ->assertSee('Pending (1)')
            ->assertSee('Export Report')
            ->assertSee('Project Status')
            ->assertSee('Rural School Supplies Program')
            ->assertSee('EDU-2026-101')
            ->assertSee('Education Assistance')
            ->assertSee('Budget / Funding')
            ->assertSee('Timeline')
            ->assertSee('Jan 2026')
            ->assertSee('Dec 2026');

        $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('role.projects.index', [
                'roleSlug' => 'project-admin',
                'search' => 'Rural School',
            ]))
            ->assertOk()
            ->assertSee('Rural School Supplies Program')
            ->assertSee('MMK 125,000.00')
            ->assertDontSee('First Generation Student Scholarships');

        $this->actingAs($admin)
            ->get(route('role.projects.index', [
                'roleSlug' => 'project-admin',
                'status_id' => $pendingProject->status_id,
            ]))
            ->assertOk()
            ->assertSee('First Generation Student Scholarships')
            ->assertDontSee('Rural School Supplies Program');
    }
}
