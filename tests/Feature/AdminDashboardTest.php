<?php

namespace Tests\Feature;

use App\Contracts\RoleAssignmentInterface;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\RoleAssignmentChange;
use App\Models\RoleRequestApplication;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_renders_the_public_homepage_for_guests_and_regular_users(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Meaningful financial support where it matters most.')
            ->assertSee('Ongoing Projects')
            ->assertSee('How It Works')
            ->assertSee('Join Our Team')
            ->assertSee('href="'.route('join-our-team').'"', false)
            ->assertSee('Apply for Fund Manager')
            ->assertSee('Apply for Assistant Admin')
            ->assertSee(route('register', ['role' => 'fund-manager']), false)
            ->assertSee(route('register', ['role' => 'assistant-admin']), false)
            ->assertSee('Log in');

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Profile Settings')
            ->assertSee('aria-label="Notifications"', false)
            ->assertSee($user->name)
            ->assertSee('href="'.route('profile.edit').'"', false);
        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_join_our_team_page_renders_without_a_remote_hero_image(): void
    {
        $this->get(route('join-our-team'))
            ->assertOk()
            ->assertSee('Bring your skills.')
            ->assertSee('Be Part of Something Meaningful')
            ->assertSee('Explore Opportunities')
            ->assertSee('Fund Manager')
            ->assertSee('Assistance Admin')
            ->assertDontSee('images.unsplash.com');
    }

    public function test_role_application_form_includes_background_details_and_document_uploads(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate([
            'name' => 'user',
            'guard_name' => 'web',
        ]));

        Role::firstOrCreate(['name' => 'fund-manager', 'guard_name' => 'web']);
        $this->actingAs($user)
            ->get(route('role-applications.create'))
            ->assertOk()
            ->assertSee('Requested role')
            ->assertSee('value="assistant-admin"', false)
            ->assertSee('Assistant Admin')
            ->assertSee('Reason for applying')
            ->assertSee('name="role"', false)
            ->assertSee('name="request_reason"', false)
            ->assertSee('name="organization_name"', false)
            ->assertSee('name="job_title"', false)
            ->assertSee('name="years_of_experience"', false)
            ->assertSee('name="education"', false)
            ->assertSee('name="experience_summary"', false)
            ->assertSee('name="documents[]"', false)
            ->assertSee('multiple', false)
            ->assertSee('documentNames', false);
    }

    public function test_admins_are_redirected_from_the_public_homepage_to_their_workspace(): void
    {
        $admin = $this->createAdminUser();

        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect('/super-admin/dashboard');
    }

    public function test_super_admin_dashboard_renders_its_reference_header_and_metrics(): void
    {
        $role = Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(Permission::query()->create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]));
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertDontSee('Administrative dashboard')
            ->assertDontSee('Monitor projects, users, and applications across the foundation.')
            ->assertSee('Super Admin Dashboard')
            ->assertSee('Key platform metrics');
    }

    public function test_super_admin_dashboard_orders_existing_summary_cards_for_the_reference_design(): void
    {
        $user = $this->createAdminUser();
        $user->roles()->firstOrFail()->givePermissionTo([
            Permission::query()->create(['name' => 'view projects', 'guard_name' => 'web']),
            Permission::query()->create(['name' => 'review role applications', 'guard_name' => 'web']),
        ]);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSeeInOrder([
                'Total Users',
                'Admin Accounts',
                'Active Projects',
                'Pending Applications',
            ]);
    }

    public function test_dashboard_renders_database_backed_totals_and_the_recent_registration_panel(): void
    {
        $user = $this->createAdminUser();
        $projectsPermission = Permission::create(['name' => 'manage projects', 'guard_name' => 'web']);
        $systemPermission = Permission::query()->firstOrCreate([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);
        $reviewPermission = Permission::create(['name' => 'review role applications', 'guard_name' => 'web']);
        $adminRole = $user->roles()->firstOrFail();
        $adminRole->givePermissionTo([$projectsPermission, $systemPermission, $reviewPermission]);
        Role::create(['name' => 'editor', 'guard_name' => 'web']);
        Permission::create(['name' => 'content.edit', 'guard_name' => 'web']);
        $registeredUser = User::factory()->create();
        $applicant = User::factory()->create();
        $requestedRole = Role::create(['name' => 'fund-manager', 'guard_name' => 'web']);
        $statusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'is_active' => true,
        ]);
        $pendingStatus = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'pending',
            'value' => 'Pending',
            'label' => 'Pending',
            'is_active' => true,
        ]);
        RoleRequestApplication::create([
            'user_id' => $applicant->id,
            'requested_role_id' => $requestedRole->id,
            'status_id' => $pendingStatus->id,
            'request_reason' => 'I would like to help manage fund activities.',
        ]);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Total Users')
            ->assertSee('Admin Accounts')
            ->assertSee('Pending Applications')
            ->assertSee('Roles')
            ->assertSee('Permissions')
            ->assertSee('System Overview')
            ->assertSee('Review applications')
            ->assertDontSee('I would like to help manage fund activities.')
            ->assertSee('Staff Accounts by Role')
            ->assertSee('Recent Registrations')
            ->assertDontSee('Manage projects')
            ->assertSee($registeredUser->email);

        $this->get(route('role.role-applications.review', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee($applicant->email)
            ->assertSee('View');
    }

    public function test_super_admin_dashboard_links_to_the_separate_fund_overview(): void
    {
        $user = $this->createAdminUser();
        $user->roles()->firstOrFail()->givePermissionTo(
            Permission::create(['name' => 'view funds', 'guard_name' => 'web'])
        );
        Project::factory()
            ->for(Category::factory())
            ->withStatus('active')
            ->create(['name' => 'Hidden Super Admin Fund Project']);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Fund Overview')
            ->assertDontSee('Verified Donation Income')
            ->assertDontSee('Project Fund Summaries')
            ->assertDontSee('Hidden Super Admin Fund Project')
            ->assertSee(route('role.fund-overview', ['roleSlug' => 'super-admin']), false);

        $this->get(route('role.fund-overview', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Verified Donation Income')
            ->assertSee('Assistance Disbursed')
            ->assertSee('Fund Balance')
            ->assertSee('Reserved for Approved Assistance')
            ->assertSee('Available for New Approvals')
            ->assertDontSee('Project Fund Summaries')
            ->assertDontSee('Hidden Super Admin Fund Project')
            ->assertViewHas('fundOverviewProjects', []);
    }

    public function test_fund_overview_shows_project_fund_summaries_only_when_project_access_is_granted(): void
    {
        $user = $this->createAdminUser();
        $user->roles()->firstOrFail()->givePermissionTo([
            Permission::create(['name' => 'view funds', 'guard_name' => 'web']),
            Permission::create(['name' => 'view projects', 'guard_name' => 'web']),
        ]);
        $project = Project::factory()
            ->for(Category::factory())
            ->withStatus('active')
            ->create(['name' => 'Super Admin Fund Overview Project']);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertDontSee('Project Fund Summaries')
            ->assertDontSee('Super Admin Fund Overview Project');

        $this->get(route('role.fund-overview', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Project Fund Summaries')
            ->assertSee('Super Admin Fund Overview Project')
            ->assertViewHas('fundOverviewProjects', function (array $projects): bool {
                $this->assertCount(1, $projects);
                $this->assertSame('0.00', $projects[0]['donation_amount']);
                $this->assertSame('0.00', $projects[0]['paid_assistance']);
                $this->assertSame('0.00', $projects[0]['reserved_assistance']);
                $this->assertSame('0.00', $projects[0]['available_balance']);

                return true;
            });
    }

    public function test_dashboard_only_shows_statistics_allowed_by_the_users_permissions(): void
    {
        $permission = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'role-administrator', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'role-administrator']))
            ->assertOk()
            ->assertSee('Roles')
            ->assertDontSee('Total users')
            ->assertDontSee('Total categories')
            ->assertDontSee('Total projects')
            ->assertDontSee('Recent registrations');
    }

    public function test_project_management_roles_see_four_category_and_project_summary_cards(): void
    {
        $categoryPermission = Permission::create(['name' => 'view categories', 'guard_name' => 'web']);
        $projectPermission = Permission::create(['name' => 'view projects', 'guard_name' => 'web']);
        $dashboardPermission = Permission::create(['name' => 'access-admin-dashboard', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'project-manager', 'guard_name' => 'web']);
        $role->givePermissionTo([$categoryPermission, $projectPermission, $dashboardPermission]);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'project-manager']))
            ->assertOk()
            ->assertSee('Total categories')
            ->assertSee('Active categories')
            ->assertSee('Total projects')
            ->assertSee('Active projects')
            ->assertSee('xl:grid-cols-4', false);
    }

    public function test_only_super_admin_can_assign_roles_during_user_management(): void
    {
        $manager = $this->createUserManager();
        Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $defaultRole = Role::create(['name' => 'user', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

        $this->actingAs(User::factory()->create())
            ->get('/super-admin/users')
            ->assertForbidden();

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.create', 'user-manager'))
            ->assertOk()
            ->assertDontSee('Role assignment');

        $this->actingAs($manager)
            ->post($this->roleRoute('role.users.store', 'user-manager'), [
                'first_name' => 'Riley',
                'middle_name' => '',
                'last_name' => 'Taylor',
                'email' => 'riley@example.com',
                'password' => 'password-123',
                'password_confirmation' => 'password-123',
                'roles_present' => '1',
                'roles' => [$role->id],
            ])
            ->assertForbidden();

        $this->actingAs($manager)
            ->post($this->roleRoute('role.users.store', 'user-manager'), [
                'first_name' => 'Riley',
                'middle_name' => '',
                'last_name' => 'Taylor',
                'email' => 'riley@example.com',
                'password' => 'password-123',
                'password_confirmation' => 'password-123',
            ])
            ->assertRedirect($this->roleRoute('role.users.index', 'user-manager'))
            ->assertSessionHasNoErrors();

        $created = User::query()->where('email', 'riley@example.com')->firstOrFail();
        $this->assertTrue($created->hasRole($defaultRole));
        $this->assertCount(1, $created->roles);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $manager->getKey(),
            'action' => 'User Created',
            'module' => 'User Management',
            'subject_type' => $created->getMorphClass(),
            'subject_id' => $created->getKey(),
        ]);
        $initialRoleAssignment = ActivityLog::query()
            ->whereNull('user_id')
            ->where('action', 'Role Assigned')
            ->where('module', 'User Management')
            ->where('subject_type', $created->getMorphClass())
            ->where('subject_id', $created->getKey())
            ->firstOrFail();
        $this->assertSame(
            ActivityLog::ROLE_CHANGE_INITIAL_ASSIGNMENT,
            $initialRoleAssignment->properties['change_type']
        );
        $this->assertSame(
            $defaultRole->getKey(),
            $initialRoleAssignment->properties['new_role_id']
        );

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.show', 'user-manager', ['user' => $created]))
            ->assertOk()
            ->assertSee('Effective permissions')
            ->assertSee('Current role');

        $this->get($this->roleRoute('role.users.edit', 'user-manager', ['user' => $created]))
            ->assertOk()
            ->assertSee('Save changes')
            ->assertDontSee('name="roles[]"', false);
    }

    public function test_users_list_does_not_show_add_user_action(): void
    {
        $this->actingAs($this->createAdminUser())
            ->get('/super-admin/users')
            ->assertOk()
            ->assertDontSee('Add user')
            ->assertDontSee('Add New User');
    }

    public function test_super_admin_cannot_create_users_from_user_management(): void
    {
        $admin = $this->createAdminUser();

        $this->actingAs($admin)
            ->get($this->roleRoute('role.users.create', 'super-admin'))
            ->assertForbidden();

        $this->post($this->roleRoute('role.users.store', 'super-admin'), [
            'first_name' => 'Blocked',
            'last_name' => 'Account',
            'email' => 'blocked@example.com',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'blocked@example.com']);
    }

    public function test_super_admin_replaces_a_users_role_and_effective_permissions(): void
    {
        $admin = $this->createAdminUser();
        $admin->roles()->firstOrFail()->givePermissionTo(Permission::create([
            'name' => 'view activity logs',
            'guard_name' => 'web',
        ]));
        $userRole = Role::create(['name' => 'user', 'guard_name' => 'web']);
        $manageProjects = Permission::create(['name' => 'manage projects', 'guard_name' => 'web']);
        $staffRole = Role::create(['name' => 'project-manager', 'guard_name' => 'web']);
        $staffRole->givePermissionTo($manageProjects);
        $user = User::factory()->create();
        $user->assignRole($userRole);

        $this->actingAs($admin)
            ->put($this->roleRoute('role.users.update', 'super-admin', ['user' => $user]), [
                'first_name' => $user->first_name,
                'middle_name' => $user->middle_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'password' => '',
                'password_confirmation' => '',
                'roles_present' => '1',
            ])
            ->assertSessionHasErrors('roles');

        $this->assertTrue($user->fresh()->hasRole($userRole));

        $this->actingAs($admin)
            ->put($this->roleRoute('role.users.update', 'super-admin', ['user' => $user]), [
                'first_name' => $user->first_name,
                'middle_name' => $user->middle_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'password' => '',
                'password_confirmation' => '',
                'roles_present' => '1',
                'roles' => [$staffRole->id],
            ])
            ->assertRedirect($this->roleRoute('role.users.show', 'super-admin', ['user' => $user]))
            ->assertSessionHasNoErrors();

        $updatedUser = $user->fresh();
        $this->assertSame([$staffRole->id], $updatedUser->roles()->pluck('roles.id')->all());
        $this->assertFalse($updatedUser->hasRole($userRole));
        $this->assertTrue($updatedUser->can('manage projects'));
        $this->assertRoleChangeLogged($user, $admin, $userRole, $staffRole);

        $newPermission = Permission::create(['name' => 'manage donations', 'guard_name' => 'web']);
        $newRole = Role::create(['name' => 'fund-manager', 'guard_name' => 'web']);
        $newRole->givePermissionTo($newPermission);

        $this->put($this->roleRoute('role.users.update', 'super-admin', ['user' => $user]), [
            'first_name' => $user->first_name,
            'middle_name' => $user->middle_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'password' => '',
            'password_confirmation' => '',
            'roles_present' => '1',
            'roles' => [$newRole->id],
        ])->assertRedirect();

        $updatedUser = $user->fresh();
        $this->assertTrue($updatedUser->hasRole($newRole));
        $this->assertFalse($updatedUser->hasRole($staffRole));
        $this->assertFalse($updatedUser->can('manage projects'));
        $this->assertTrue($updatedUser->can('manage donations'));
        $this->assertRoleChangeLogged($user, $admin, $staffRole, $newRole);

        $this->actingAs($admin)
            ->get($this->roleRoute('role.users.show', 'super-admin', ['user' => $user]))
            ->assertOk()
            ->assertSee('Current role')
            ->assertSee('Fund Manager')
            ->assertSee('Role history')
            ->assertSee('Project Manager');
    }

    public function test_super_admin_can_replace_fund_manager_with_assistance_admin(): void
    {
        $admin = $this->createAdminUser();
        $fundManagerRole = Role::query()->firstOrCreate([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $assistantAdminRole = Role::query()->firstOrCreate([
            'name' => 'assistant-admin',
            'guard_name' => 'web',
        ]);
        $fundsPermission = Permission::create(['name' => 'view funds', 'guard_name' => 'web']);
        $assistancePermission = Permission::create([
            'name' => 'review assistance applications',
            'guard_name' => 'web',
        ]);
        $fundManagerRole->givePermissionTo($fundsPermission);
        $assistantAdminRole->syncPermissions($assistancePermission);
        $user = User::factory()->create();
        $user->assignRole($fundManagerRole);

        $this->actingAs($admin)
            ->put($this->roleRoute('role.users.update', 'super-admin', ['user' => $user]), [
                'first_name' => $user->first_name,
                'middle_name' => $user->middle_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'password' => '',
                'password_confirmation' => '',
                'roles_present' => '1',
                'roles' => [$assistantAdminRole->getKey()],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $updatedUser = $user->fresh();
        $this->assertSame([$fundManagerRole->getKey()], $updatedUser->roles()->pluck('roles.id')->all());
        $change = RoleAssignmentChange::query()
            ->where('user_id', $user->getKey())
            ->where('status', RoleAssignmentChange::STATUS_PENDING)
            ->firstOrFail();
        $this->assertSame($assistantAdminRole->getKey(), (int) $change->target_role_id);
        $this->assertTrue($updatedUser->can('view funds'));
        $this->assertFalse($updatedUser->can('review assistance applications'));

        app(RoleAssignmentInterface::class)->confirmRoleAssignmentChange($updatedUser, $change);

        $updatedUser = $user->fresh();
        $this->assertSame([$assistantAdminRole->getKey()], $updatedUser->roles()->pluck('roles.id')->all());
        $this->assertFalse($updatedUser->hasRole($fundManagerRole));
        $this->assertFalse($updatedUser->can('view funds'));
        $this->assertTrue($updatedUser->can('review assistance applications'));
        $this->assertSame(RoleAssignmentChange::STATUS_CONFIRMED, $change->fresh()->status);
    }

    public function test_super_admin_can_change_fund_manager_and_assistant_admin_back_to_user(): void
    {
        $admin = $this->createAdminUser();
        $userRole = Role::query()->firstOrCreate(['name' => 'user', 'guard_name' => 'web']);

        foreach (['fund-manager', 'assistant-admin'] as $roleName) {
            $staffRole = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $account = User::factory()->create();
            $account->assignRole($staffRole);

            $this->actingAs($admin)
                ->put($this->roleRoute('role.users.update', 'super-admin', ['user' => $account]), [
                    'first_name' => $account->first_name,
                    'middle_name' => $account->middle_name,
                    'last_name' => $account->last_name,
                    'email' => $account->email,
                    'password' => '',
                    'password_confirmation' => '',
                    'roles_present' => '1',
                    'roles' => [$userRole->getKey()],
                ])
                ->assertRedirect()
                ->assertSessionHasNoErrors();

            $updatedAccount = $account->fresh();
            $this->assertTrue($updatedAccount->hasRole($staffRole));
            $this->assertFalse($updatedAccount->hasRole($userRole));
            $this->assertCount(1, $updatedAccount->roles);
            $change = RoleAssignmentChange::query()
                ->where('user_id', $account->getKey())
                ->where('status', RoleAssignmentChange::STATUS_PENDING)
                ->firstOrFail();
            $this->assertSame($userRole->getKey(), (int) $change->target_role_id);

            app(RoleAssignmentInterface::class)->confirmRoleAssignmentChange($updatedAccount, $change);

            $updatedAccount = $account->fresh();
            $this->assertTrue($updatedAccount->hasRole($userRole));
            $this->assertFalse($updatedAccount->hasRole($staffRole));
            $this->assertCount(1, $updatedAccount->roles);
            $this->assertSame(RoleAssignmentChange::STATUS_CONFIRMED, $change->fresh()->status);
        }
    }

    public function test_regular_user_cannot_change_their_own_role(): void
    {
        $userRole = Role::create(['name' => 'user', 'guard_name' => 'web']);
        $staffRole = Role::create(['name' => 'fund-manager', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($userRole);

        $this->actingAs($user)
            ->put($this->roleRoute('role.users.update', 'user', ['user' => $user]), [
                'first_name' => $user->first_name,
                'middle_name' => $user->middle_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'password' => '',
                'password_confirmation' => '',
                'roles_present' => '1',
                'roles' => [$staffRole->getKey()],
            ])
            ->assertForbidden();

        $this->assertTrue($user->fresh()->hasRole($userRole));
        $this->assertCount(1, $user->fresh()->roles);
    }

    public function test_role_dashboard_allows_switching_between_assigned_roles(): void
    {
        $user = $this->createAdminUser();
        $secondRole = Role::create(['name' => 'user-administrator', 'guard_name' => 'web']);
        $secondRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'view funds',
            'guard_name' => 'web',
        ]));
        $user->assignRole($secondRole);

        $this->actingAs($user)
            ->get('/super-admin/dashboard')
            ->assertOk()
            ->assertSee('Super Admin Dashboard')
            ->assertSee('action="'.route('active-role.update').'"', false)
            ->assertSee('name="role_id" value="'.$secondRole->getKey().'"', false);

        $this->post(route('active-role.update'), ['role_id' => $secondRole->getKey()])
            ->assertRedirect(route('role.dashboard', ['roleSlug' => 'user-administrator']))
            ->assertSessionHas('active_role_id', $secondRole->getKey());

        $this->get('/user-administrator/dashboard')
            ->assertOk()
            ->assertSee('Switch workspace');

        $this->get('/super-admin/dashboard')->assertForbidden();
        $restrictedRole = Role::create(['name' => 'restricted-role', 'guard_name' => 'web']);
        $this->post(route('active-role.update'), ['role_id' => $restrictedRole->getKey()])
            ->assertForbidden()
            ->assertSessionHas('active_role_id', $secondRole->getKey());
        $this->get('/restricted-role/dashboard')->assertForbidden();
        $duplicateRoleA = Role::create(['name' => 'duplicate slug', 'guard_name' => 'web']);
        $duplicateRoleB = Role::create(['name' => 'duplicate-slug', 'guard_name' => 'web']);
        $slugA = AdminDashboardAccess::slugFor($duplicateRoleA);
        $slugB = AdminDashboardAccess::slugFor($duplicateRoleB);
        $this->assertNotSame($slugA, $slugB);
        $this->get(route('role.dashboard', ['roleSlug' => $slugA]))->assertForbidden();
        $this->get(route('role.dashboard', ['roleSlug' => $slugB]))->assertForbidden();
        $this->get('/unknown-role/dashboard')->assertNotFound();

        $this->get(route('dashboard'))
            ->assertRedirect(route('role.dashboard', ['roleSlug' => 'super-admin']));
    }

    public function test_super_admin_cannot_assign_multiple_roles_at_once(): void
    {
        $admin = $this->createAdminUser();
        $userRole = Role::create(['name' => 'user', 'guard_name' => 'web']);
        $fundManagerRole = Role::create(['name' => 'fund-manager', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($userRole);

        $this->actingAs($admin)
            ->put($this->roleRoute('role.users.update', 'super-admin', ['user' => $user]), [
                'first_name' => $user->first_name,
                'middle_name' => $user->middle_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'password' => '',
                'password_confirmation' => '',
                'roles_present' => '1',
                'roles' => [$userRole->getKey(), $fundManagerRole->getKey()],
            ])
            ->assertSessionHasErrors('roles');

        $updatedUser = $user->fresh();
        $this->assertTrue($updatedUser->hasRole($userRole));
        $this->assertFalse($updatedUser->hasRole($fundManagerRole));
        $this->assertCount(1, $updatedUser->roles);
    }

    public function test_staff_workspace_hides_personal_history_links_without_records(): void
    {
        $memberRole = Role::create([
            'name' => 'user',
            'guard_name' => 'web',
        ]);
        $memberRole->givePermissionTo([
            Permission::create(['name' => 'view own donations', 'guard_name' => 'web']),
            Permission::create(['name' => 'submit assistance applications', 'guard_name' => 'web']),
        ]);

        $fundManagerRole = Role::create([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $fundManagerRole->givePermissionTo([
            Permission::create(['name' => 'view funds', 'guard_name' => 'web']),
            Permission::create(['name' => 'view payments', 'guard_name' => 'web']),
            Permission::create(['name' => 'view own assistance applications', 'guard_name' => 'web']),
        ]);

        $user = User::factory()->create();
        $user->assignRole($fundManagerRole);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertDontSee('href="'.route('role.my-donations', ['roleSlug' => 'fund-manager']).'"', false)
            ->assertDontSee('href="'.route('role.my-assistance-applications', ['roleSlug' => 'fund-manager']).'"', false);

        $this->assertTrue($user->fresh()->hasRole('fund-manager'));
        $this->assertCount(1, $user->fresh()->roles);
    }

    public function test_staff_cannot_access_member_only_personal_histories(): void
    {
        $staffRole = Role::create([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $staffRole->givePermissionTo([
            Permission::create(['name' => 'view funds', 'guard_name' => 'web']),
            Permission::create(['name' => 'view payments', 'guard_name' => 'web']),
            Permission::create(['name' => 'view own assistance applications', 'guard_name' => 'web']),
        ]);
        $user = User::factory()->create();
        $user->assignRole($staffRole);

        $this->actingAs($user)
            ->get(route('role.my-donations', ['roleSlug' => 'fund-manager']))
            ->assertForbidden();

        $this->get(route('role.my-assistance-applications', ['roleSlug' => 'fund-manager']))
            ->assertForbidden();
    }

    public function test_role_profile_routes_are_assignment_bound_and_use_the_role_dashboard_layout(): void
    {
        $role = Role::create(['name' => 'profile-administrator', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);
        $otherRole = Role::create(['name' => 'other-administrator', 'guard_name' => 'web']);

        $this->actingAs($user)
            ->get('/profile-administrator/profile')
            ->assertOk()
            ->assertSee('Workspace')
            ->assertSee('Account')
            ->assertSee($user->email)
            ->assertSee('href="'.route('role.twofactor.setup', ['roleSlug' => 'profile-administrator']).'"', false);

        $this->get('/profile')
            ->assertStatus(307)
            ->assertRedirect('/profile-administrator/profile');

        $this->patch('/profile-administrator/profile', [
            'name' => 'Updated Role Profile',
            'email' => $user->email,
        ])->assertRedirect('/profile-administrator/profile');
        $this->assertSame('Updated Role Profile', $user->fresh()->name);

        $this->get('/other-administrator/profile')->assertForbidden();
    }

    public function test_super_admin_and_staff_management_pages_use_their_role_prefixes(): void
    {
        $superAdmin = $this->createAdminUser();
        $superAdminRoute = fn (string $name, array $parameters = []): string => $this->roleRoute(
            "role.{$name}",
            'super-admin',
            $parameters
        );

        $this->actingAs($superAdmin)
            ->get('/super-admin/dashboard')
            ->assertOk()
            ->assertSee('href="'.$superAdminRoute('users.index').'"', false)
            ->assertSee('href="'.$superAdminRoute('roles.index').'"', false)
            ->assertSee('href="'.$superAdminRoute('permissions.index').'"', false);

        $this->get($superAdminRoute('users.index'))->assertOk();
        $this->get($superAdminRoute('roles.index'))->assertOk();
        $this->get($superAdminRoute('permissions.index'))->assertOk();
        $this->get('/roles')->assertStatus(307)->assertRedirect('/super-admin/roles');

        $manageUsers = Permission::query()
            ->where('name', 'manage users')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $staffRole = Role::create(['name' => 'staff', 'guard_name' => 'web']);
        $staffRole->givePermissionTo($manageUsers);
        $staff = User::factory()->create();
        $staff->assignRole($staffRole);
        Role::create(['name' => 'another-role', 'guard_name' => 'web']);

        $this->actingAs($staff)
            ->get('/staff/users')
            ->assertOk()
            ->assertSee('href="'.$this->roleRoute('role.users.index', 'staff').'"', false);

        $this->get('/another-role/users')->assertForbidden();
    }

    public function test_live_tables_search_and_combine_the_supported_filters(): void
    {
        $manager = $this->createUserManager();
        $role = Role::create(['name' => 'support-operator', 'guard_name' => 'web']);
        $matched = User::factory()->create([
            'first_name' => 'Jordan',
            'last_name' => 'Searchable',
            'email' => 'jordan.searchable@example.com',
            'email_verified_at' => now(),
        ]);
        $matched->assignRole($role);
        $alsoMatched = User::factory()->create([
            'first_name' => 'Avery',
            'email' => 'aaron.searchable@example.com',
            'email_verified_at' => now(),
        ]);
        $alsoMatched->assignRole($role);
        User::factory()->create([
            'first_name' => 'Jordan',
            'email' => 'jordan.unverified@example.com',
            'email_verified_at' => null,
        ]);

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', [
                'search' => 'support',
                'role' => $role->id,
                'verified' => 'verified',
                'sort' => 'email',
                'direction' => 'asc',
            ]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSeeInOrder(['aaron.searchable@example.com', 'jordan.searchable@example.com'])
            ->assertSee('jordan.searchable@example.com')
            ->assertDontSee('jordan.unverified@example.com')
            ->assertSee('Showing 1–2 of 2');
    }

    public function test_role_and_permission_tables_support_ajax_search_and_sorting(): void
    {
        $roleAdmin = $this->createRoleManager();
        Role::create(['name' => 'editor-role', 'guard_name' => 'web']);
        Role::create(['name' => 'editor-alpha', 'guard_name' => 'web']);
        Permission::create(['name' => 'users.export', 'guard_name' => 'web']);
        Permission::create(['name' => 'users.import', 'guard_name' => 'web']);

        $this->actingAs($roleAdmin)
            ->get($this->roleRoute('role.roles.index', 'role-manager', ['search' => 'editor', 'sort' => 'name', 'direction' => 'desc']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertSeeInOrder(['editor-role', 'editor-alpha'])
            ->assertDontSee('user-manager');

        $permissionAdmin = $this->createPermissionManager();
        $this->actingAs($permissionAdmin)
            ->get($this->roleRoute('role.permissions.index', 'permission-manager', ['search' => 'users.', 'sort' => 'name', 'direction' => 'desc']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertSeeInOrder(['users.import', 'users.export'])
            ->assertDontSee('roles.manage');
    }

    public function test_user_listing_query_count_does_not_grow_with_result_count(): void
    {
        $manager = $this->createUserManager();
        User::factory()->create(['email' => 'one.result@example.com']);
        foreach (range(1, 18) as $index) {
            User::factory()->create(['email' => "batch{$index}@example.com"]);
        }

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'warmup']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();

        $selectCount = 0;
        DB::listen(function (QueryExecuted $query) use (&$selectCount): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
                $selectCount++;
            }
        });

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'one.result']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();
        $singleResultQueryCount = $selectCount;

        $selectCount = 0;
        $this->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'batch']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();

        $this->assertLessThanOrEqual(1, abs($singleResultQueryCount - $selectCount));

        $this->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'batch', 'page' => 2]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])
            ->assertOk()
            ->assertSee('Showing 16–18 of 18');
    }

    private function assertRoleChangeLogged(User $subject, User $actor, Role $oldRole, Role $newRole): void
    {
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
        $this->assertSame(ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT, $log->properties['change_type']);
    }

    private function createUserManager(): User
    {
        $permission = Permission::create([
            'name' => 'manage users',
            'guard_name' => 'web',
        ]);
        $role = Role::create([
            'name' => 'user-manager',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $manager = User::factory()->create();
        $manager->assignRole($role);

        return $manager;
    }

    private function createRoleManager(): User
    {
        $permission = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createPermissionManager(): User
    {
        $permission = Permission::create(['name' => 'manage permissions', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'permission-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createAdminUser(): User
    {
        $permissions = collect([
            'manage users',
            'manage roles',
            'manage permissions',
            'manage system permissions',
        ])->map(fn (string $name) => Permission::create([
            'name' => $name,
            'guard_name' => 'web',
        ]));
        $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->syncPermissions($permissions);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
