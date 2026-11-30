<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_crud_requires_permission_and_published_projects_appear_publicly(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'project-manager', 'guard_name' => 'web']);
        $user->assignRole($role);

        $this->actingAs($user)
            ->get($this->roleRoute('role.projects.index', 'project-manager'))
            ->assertForbidden();

        $permission = Permission::create(['name' => 'manage projects', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);

        $index = $this->roleRoute('role.projects.index', 'project-manager');
        $this->get($index)->assertOk()->assertSee('Project catalog');
        $this->get($this->roleRoute('role.projects.create', 'project-manager'))->assertOk();

        $this->post($index, [
            'title' => 'Student Education Assistance 2026',
            'category' => 'Education',
            'summary' => 'Tuition and study grants for students.',
            'status' => 'ongoing',
            'raised_percent' => 78,
            'window' => 'Applications open',
            'is_published' => 1,
        ])->assertRedirect($index)->assertSessionHasNoErrors();

        $project = Project::query()->firstOrFail();
        $this->assertSame('student-education-assistance-2026', $project->slug);
        $this->assertTrue($project->is_published);
        $this->get($this->roleRoute('role.projects.show', 'project-manager', ['project' => $project]))
            ->assertOk()
            ->assertSee($project->title);
        $this->get($this->roleRoute('role.projects.edit', 'project-manager', ['project' => $project]))
            ->assertOk()
            ->assertSee('Edit project');
        $this->get(route('home'))->assertOk()->assertSee($project->title);
        $this->get(route('projects.show', $project->slug))->assertOk()->assertSee($project->summary);

        $this->put($this->roleRoute('role.projects.update', 'project-manager', ['project' => $project]), [
            'title' => 'Student Education Support',
            'slug' => 'student-education-support',
            'category' => 'Education',
            'summary' => 'Updated support summary.',
            'status' => 'completed',
            'raised_percent' => 100,
            'period' => '2026 cycle',
            'outcome' => 'Students supported.',
            'is_published' => 1,
        ])->assertRedirect($this->roleRoute('role.projects.show', 'project-manager', ['project' => $project]));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'slug' => 'student-education-support',
            'status' => 'completed',
        ]);

        $this->delete($this->roleRoute('role.projects.destroy', 'project-manager', ['project' => $project]))
            ->assertRedirect($index);
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->get(route('projects.show', 'student-education-support'))->assertNotFound();
    }

    public function test_project_validation_rejects_duplicate_slugs_and_invalid_progress(): void
    {
        $manager = $this->createProjectManager();
        Project::query()->create([
            'title' => 'Existing project',
            'slug' => 'existing-project',
            'category' => 'Education',
            'summary' => 'Existing summary.',
            'status' => 'ongoing',
        ]);

        $this->actingAs($manager)
            ->post($this->roleRoute('role.projects.store', 'project-manager'), [
                'title' => 'Another project',
                'slug' => 'existing-project',
                'category' => 'Education',
                'summary' => 'Another summary.',
                'status' => 'ongoing',
                'raised_percent' => 101,
            ])
            ->assertSessionHasErrors(['slug', 'raised_percent']);
    }

    public function test_unpublished_projects_are_hidden_from_the_public_catalog(): void
    {
        $project = Project::query()->create([
            'title' => 'Draft program',
            'slug' => 'draft-program',
            'category' => 'Education',
            'summary' => 'This project is not ready to publish.',
            'status' => 'ongoing',
            'is_published' => false,
        ]);

        $this->get(route('home'))->assertOk()->assertDontSee($project->title);
        $this->get(route('projects.show', $project->slug))->assertNotFound();
    }

    private function createProjectManager(): User
    {
        $permission = Permission::create(['name' => 'manage projects', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'project-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
