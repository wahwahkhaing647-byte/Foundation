<?php

namespace Tests\Feature\Authorization;

use App\Contracts\RoleAssignmentInterface;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Permissions;
use App\Services\roles;
use App\Services\users;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_inherits_permissions_from_each_assigned_role(): void
    {
        $readPermission = Permission::create([
            'name' => 'content.read',
            'guard_name' => 'web',
        ]);
        $writePermission = Permission::create([
            'name' => 'content.write',
            'guard_name' => 'web',
        ]);

        $reader = Role::create(['name' => 'reader', 'guard_name' => 'web']);
        $writer = Role::create(['name' => 'writer', 'guard_name' => 'web']);
        $reader->givePermissionTo($readPermission);
        $writer->givePermissionTo($writePermission);

        $user = User::factory()->create();
        $user->assignRole([$reader, $writer]);

        $this->assertCount(1, $reader->permissions);
        $this->assertCount(2, $user->roles);
        $this->assertTrue($user->can('content.read'));
        $this->assertTrue($user->can('content.write'));
    }

    public function test_direct_user_permission_alone_does_not_authorize_access(): void
    {
        $permission = Permission::create([
            'name' => 'manage permissions',
            'guard_name' => 'web',
        ]);
        $systemPermission = Permission::create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);
        $viewerRole = Role::create([
            'name' => 'permission-viewer',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($viewerRole);
        $user->givePermissionTo($permission, $systemPermission);

        $this->assertDatabaseHas('model_has_permissions', [
            'permission_id' => $permission->getKey(),
            'model_type' => User::class,
            'model_id' => $user->getKey(),
        ]);
        $this->assertFalse($user->can('manage permissions'));
        $this->assertFalse($user->can('access-admin-dashboard'));
        $this->assertFalse(AdminDashboardAccess::isSuperAdmin($user));

        $this->actingAs($user)
            ->get($this->roleRoute('role.permissions.index', 'permission-viewer'))
            ->assertForbidden();
    }

    public function test_role_prefixed_routes_use_only_the_active_roles_permissions(): void
    {
        $permission = Permission::create([
            'name' => 'manage permissions',
            'guard_name' => 'web',
        ]);
        $viewerRole = Role::create([
            'name' => 'viewer',
            'guard_name' => 'web',
        ]);
        $managerRole = Role::create([
            'name' => 'manager',
            'guard_name' => 'web',
        ]);
        $managerRole->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole([$viewerRole, $managerRole]);

        $this->actingAs($user)
            ->withSession(['active_role_id' => $viewerRole->getKey()])
            ->get($this->roleRoute('role.permissions.index', 'viewer'))
            ->assertForbidden();

        $this->withSession(['active_role_id' => $managerRole->getKey()])
            ->get($this->roleRoute('role.permissions.index', 'manager'))
            ->assertOk();
    }

    public function test_active_role_context_does_not_replace_another_users_role_permissions(): void
    {
        $adminPermission = Permission::query()->firstOrCreate([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);
        $targetPermission = Permission::create([
            'name' => 'manage projects',
            'guard_name' => 'web',
        ]);
        $adminRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $targetRole = Role::create(['name' => 'project-manager', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($adminPermission);
        $targetRole->givePermissionTo($targetPermission);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);
        $target = User::factory()->create();
        $target->assignRole($targetRole);

        $this->actingAs($admin)
            ->get($this->roleRoute('role.dashboard', 'super-admin'))
            ->assertOk();

        $this->assertTrue($target->fresh()->can('manage projects'));
        $this->assertFalse($admin->fresh()->can('manage projects'));
    }

    public function test_active_role_can_be_switched_and_the_new_role_controls_route_access(): void
    {
        $permission = Permission::create([
            'name' => 'manage permissions',
            'guard_name' => 'web',
        ]);
        $viewerRole = Role::create(['name' => 'viewer', 'guard_name' => 'web']);
        $managerRole = Role::create(['name' => 'manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($permission);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole([$viewerRole, $managerRole]);

        $this->actingAs($user)
            ->withSession(['active_role_id' => $viewerRole->getKey()])
            ->post(route('active-role.update'), [
                'role_id' => $managerRole->getKey(),
            ])
            ->assertRedirect(route('role.dashboard', ['roleSlug' => 'manager']))
            ->assertSessionHas('active_role_id', $managerRole->getKey());

        $this->get($this->roleRoute('role.permissions.index', 'manager'))
            ->assertOk();
        $this->get($this->roleRoute('role.permissions.index', 'viewer'))
            ->assertForbidden();
    }

    public function test_active_role_switch_rejects_unassigned_roles_without_changing_session(): void
    {
        $viewerRole = Role::create(['name' => 'viewer', 'guard_name' => 'web']);
        $unassignedRole = Role::create(['name' => 'unassigned', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($viewerRole);

        $this->actingAs($user)
            ->withSession(['active_role_id' => $viewerRole->getKey()])
            ->post(route('active-role.update'), [
                'role_id' => $unassignedRole->getKey(),
            ])
            ->assertForbidden()
            ->assertSessionHas('active_role_id', $viewerRole->getKey());

        $this->post(route('active-role.update'), [
            'role_id' => 'not-an-id',
        ])->assertSessionHasErrors('role_id');
    }

    public function test_guest_cannot_switch_active_roles(): void
    {
        $role = Role::create(['name' => 'viewer', 'guard_name' => 'web']);

        $this->post(route('active-role.update'), ['role_id' => $role->getKey()])
            ->assertRedirect(route('login'));
    }

    public function test_inactive_super_admin_role_does_not_grant_active_role_exceptions(): void
    {
        $manageSystemPermissions = Permission::create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);
        $manageRoles = Permission::create([
            'name' => 'manage roles',
            'guard_name' => 'web',
        ]);
        $manageUsers = Permission::create([
            'name' => 'manage users',
            'guard_name' => 'web',
        ]);
        $hiddenPermission = Permission::create([
            'name' => 'content.publish',
            'guard_name' => 'web',
        ]);
        $superAdminRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdminRole->givePermissionTo($manageSystemPermissions);
        $managerRole = Role::create(['name' => 'manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo([$manageRoles, $manageUsers]);
        $protectedRole = Role::create(['name' => 'protected-role', 'guard_name' => 'web']);
        $protectedRole->givePermissionTo($hiddenPermission);
        $actor = User::factory()->create(['email_verified_at' => now()]);
        $actor->assignRole([$superAdminRole, $managerRole]);
        $targetUser = User::factory()->create();
        $targetUser->assignRole($protectedRole);

        $this->actingAs($actor)
            ->withSession(['active_role_id' => $managerRole->getKey()])
            ->get($this->roleRoute('role.roles.edit', 'manager', ['role' => $protectedRole]))
            ->assertForbidden();

        $this->put($this->roleRoute('role.roles.update', 'manager', ['role' => $protectedRole]), [
            'name' => 'protected-role',
            'permissions' => [$hiddenPermission->getKey()],
        ])->assertSessionHasErrors('permissions');

        $this->get($this->roleRoute('role.users.edit', 'manager', ['user' => $targetUser]))
            ->assertForbidden();

        $this->put($this->roleRoute('role.users.update', 'manager', ['user' => $targetUser]), [
            'first_name' => $targetUser->first_name,
            'middle_name' => $targetUser->middle_name,
            'last_name' => $targetUser->last_name,
            'email' => $targetUser->email,
            'password' => '',
            'password_confirmation' => '',
            'roles_present' => '1',
            'roles' => [$protectedRole->getKey()],
        ])->assertForbidden();
    }

    public function test_manage_disbursements_is_restricted_to_the_two_designated_roles(): void
    {
        $manageRoles = Permission::create([
            'name' => 'manage roles',
            'guard_name' => 'web',
        ]);
        $manageSystemPermissions = Permission::create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);
        $disbursementPermission = Permission::query()->firstOrCreate([
            'name' => 'manage disbursements',
            'guard_name' => 'web',
        ]);
        $adminRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo([$manageRoles, $manageSystemPermissions]);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->post($this->roleRoute('role.roles.store', 'super-admin'), [
                'name' => 'custom-fund-role',
                'permissions' => [$disbursementPermission->getKey()],
            ])
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('roles', [
            'name' => 'custom-fund-role',
            'guard_name' => 'web',
        ]);

        $customRole = Role::create(['name' => 'custom-fund-role', 'guard_name' => 'web']);

        try {
            app(roles::class)->updateWithPermissions($customRole, [
                'name' => $customRole->name,
                'permissions' => [$disbursementPermission->getKey()],
            ]);
            $this->fail('A custom role must not receive manage disbursements.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('permissions', $exception->errors());
        }

        try {
            app(Permissions::class)->assignPermissionToRole(
                (int) $customRole->getKey(),
                (int) $disbursementPermission->getKey()
            );
            $this->fail('The permission service must enforce disbursement role exclusivity.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('permission', $exception->errors());
        }

        $this->assertDatabaseMissing('role_has_permissions', [
            'role_id' => $customRole->getKey(),
            'permission_id' => $disbursementPermission->getKey(),
        ]);

        $fundManager = Role::create(['name' => 'fund-manager', 'guard_name' => 'web']);
        app(roles::class)->updateWithPermissions($fundManager, [
            'name' => 'fund-manager',
            'permissions' => [$disbursementPermission->getKey()],
        ]);
        $this->assertDatabaseHas('role_has_permissions', [
            'role_id' => $fundManager->getKey(),
            'permission_id' => $disbursementPermission->getKey(),
        ]);
    }

    public function test_super_admin_access_comes_from_its_role_permissions(): void
    {
        $permissions = collect([
            'manage system permissions',
            'manage permissions',
        ])->map(fn (string $name) => Permission::create([
            'name' => $name,
            'guard_name' => 'web',
        ]));
        $superAdminRole = Role::create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $superAdminRole->givePermissionTo($permissions);
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole($superAdminRole);

        $this->assertTrue(AdminDashboardAccess::isSuperAdmin($superAdmin));
        $this->assertTrue($superAdmin->can('manage permissions'));
        $this->assertDatabaseMissing('model_has_permissions', [
            'model_type' => User::class,
            'model_id' => $superAdmin->getKey(),
        ]);

        $this->actingAs($superAdmin)
            ->get($this->roleRoute('role.permissions.index', 'super-admin'))
            ->assertOk();
    }

    public function test_role_assignment_workflow_does_not_create_direct_user_permissions(): void
    {
        $systemPermission = Permission::create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);
        $superAdminRole = Role::create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $superAdminRole->givePermissionTo($systemPermission);
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole($superAdminRole);

        $targetRole = Role::create([
            'name' => 'new-user-role',
            'guard_name' => 'web',
        ]);
        $target = User::factory()->create();

        $this->actingAs($superAdmin);
        app(users::class)->assignRoleToUser($target->getKey(), $targetRole->getKey());

        $this->assertDatabaseHas('model_has_roles', [
            'role_id' => $targetRole->getKey(),
            'model_type' => User::class,
            'model_id' => $target->getKey(),
        ]);
        $this->assertDatabaseMissing('model_has_permissions', [
            'model_type' => User::class,
            'model_id' => $target->getKey(),
        ]);
    }

    public function test_user_direct_permission_cleanup_preserves_other_models_and_role_grants(): void
    {
        $permission = Permission::create([
            'name' => 'content.read',
            'guard_name' => 'web',
        ]);
        $readerRole = Role::create([
            'name' => 'reader',
            'guard_name' => 'web',
        ]);
        $readerRole->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->givePermissionTo($permission);
        $otherModelType = 'App\\\\Models\\\\AuditOnlyModel';
        DB::table('model_has_permissions')->insert([
            'permission_id' => $permission->getKey(),
            'model_type' => $otherModelType,
            'model_id' => 987654,
        ]);

        $migration = require database_path(
            'migrations/2026_12_20_203000_remove_user_direct_permission_assignments.php'
        );
        $migration->up();

        $this->assertDatabaseMissing('model_has_permissions', [
            'permission_id' => $permission->getKey(),
            'model_type' => User::class,
            'model_id' => $user->getKey(),
        ]);
        $this->assertDatabaseHas('model_has_permissions', [
            'permission_id' => $permission->getKey(),
            'model_type' => $otherModelType,
            'model_id' => 987654,
        ]);
        $this->assertDatabaseHas('role_has_permissions', [
            'permission_id' => $permission->getKey(),
            'role_id' => $readerRole->getKey(),
        ]);
    }

    public function test_financial_permission_migration_limits_disbursement_to_designated_roles(): void
    {
        $manageDisbursements = Permission::query()->firstOrCreate([
            'name' => 'manage disbursements',
            'guard_name' => 'web',
        ]);
        $viewFunds = Permission::create([
            'name' => 'view funds',
            'guard_name' => 'web',
        ]);
        $roles = collect([
            'super-admin',
            'fund-manager',
            'assistant-admin',
            'user',
            'custom-fund-role',
        ])->mapWithKeys(fn (string $name): array => [
            $name => Role::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]),
        ]);

        foreach ($roles as $role) {
            $role->givePermissionTo($manageDisbursements);
        }
        $roles['assistant-admin']->givePermissionTo($viewFunds);
        $user = User::factory()->create();
        $user->givePermissionTo($manageDisbursements);
        $otherModelType = 'App\\\\Models\\\\AuditOnlyModel';
        DB::table('model_has_permissions')->insert([
            'permission_id' => $manageDisbursements->getKey(),
            'model_type' => $otherModelType,
            'model_id' => 987654,
        ]);

        $migration = require database_path(
            'migrations/2026_12_19_155000_update_financial_role_permissions.php'
        );
        $migration->up();

        foreach (['super-admin', 'fund-manager'] as $name) {
            $this->assertDatabaseHas('role_has_permissions', [
                'role_id' => $roles[$name]->getKey(),
                'permission_id' => $manageDisbursements->getKey(),
            ]);
        }
        foreach (['assistant-admin', 'user', 'custom-fund-role'] as $name) {
            $this->assertDatabaseMissing('role_has_permissions', [
                'role_id' => $roles[$name]->getKey(),
                'permission_id' => $manageDisbursements->getKey(),
            ]);
        }
        $this->assertDatabaseHas('role_has_permissions', [
            'role_id' => $roles['assistant-admin']->getKey(),
            'permission_id' => $viewFunds->getKey(),
        ]);
        $this->assertDatabaseMissing('model_has_permissions', [
            'permission_id' => $manageDisbursements->getKey(),
            'model_type' => User::class,
            'model_id' => $user->getKey(),
        ]);
        $this->assertDatabaseHas('model_has_permissions', [
            'permission_id' => $manageDisbursements->getKey(),
            'model_type' => $otherModelType,
            'model_id' => 987654,
        ]);
    }

    public function test_database_allows_multiple_roles_for_the_same_account(): void
    {
        $firstRole = Role::create(['name' => 'first-role', 'guard_name' => 'web']);
        $secondRole = Role::create(['name' => 'second-role', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole([$firstRole, $secondRole]);

        $this->assertTrue($user->fresh()->hasRole($firstRole));
        $this->assertTrue($user->fresh()->hasRole($secondRole));
        $this->assertCount(2, $user->fresh()->roles);
    }

    public function test_spatie_permission_middleware_allows_granted_access_and_denies_others(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'permission-manager', 'guard_name' => 'web']);

        $this->actingAs($user)
            ->get($this->roleRoute('role.permissions.index', 'permission-manager'))
            ->assertForbidden();

        $permission = Permission::create([
            'name' => 'manage permissions',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);
        $user->assignRole($role);

        $this->get($this->roleRoute('role.permissions.index', 'permission-manager'))->assertOk();
        $this->get($this->roleRoute('role.permissions.create', 'permission-manager'))->assertOk();

        $permissionToEdit = Permission::create([
            'name' => 'content.review',
            'guard_name' => 'web',
        ]);
        $this->get($this->roleRoute('role.permissions.edit', 'permission-manager', ['permission' => $permissionToEdit]))->assertOk();
    }

    public function test_can_middleware_and_policy_protect_role_management(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);

        $this->actingAs($user)
            ->get($this->roleRoute('role.roles.index', 'role-manager'))
            ->assertForbidden();

        $permission = Permission::create([
            'name' => 'manage roles',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);
        $user->assignRole($role);

        $this->get($this->roleRoute('role.roles.index', 'role-manager'))->assertOk();
        $this->get($this->roleRoute('role.roles.create', 'role-manager'))->assertOk();
    }

    public function test_role_management_creates_and_syncs_permissions(): void
    {
        $manageRoles = Permission::create([
            'name' => 'manage roles',
            'guard_name' => 'web',
        ]);
        $contentPermission = Permission::create([
            'name' => 'content.publish',
            'guard_name' => 'web',
        ]);
        $managerRole = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($manageRoles, $contentPermission);
        $user = User::factory()->create();
        $user->assignRole($managerRole);

        $this->actingAs($user)
            ->post($this->roleRoute('role.roles.store', 'role-manager'), [
                'name' => 'publisher',
                'permissions' => [(string) $contentPermission->id],
            ])
            ->assertRedirect($this->roleRoute('role.roles.index', 'role-manager'));

        $role = Role::query()->where('name', 'publisher')->firstOrFail();
        $this->get($this->roleRoute('role.roles.edit', 'role-manager', ['role' => $role]))->assertOk();
        $this->assertTrue($role->hasPermissionTo($contentPermission));

        $this->put($this->roleRoute('role.roles.update', 'role-manager', ['role' => $role]), [
            'name' => 'publisher',
            'permissions' => [],
        ])->assertRedirect($this->roleRoute('role.roles.index', 'role-manager'));

        $this->assertCount(0, $role->fresh()->permissions);
    }

    public function test_permission_added_by_super_admin_appears_in_role_sidebar_on_next_request(): void
    {
        $manageRoles = Permission::create([
            'name' => 'manage roles',
            'guard_name' => 'web',
        ]);
        $manageSystemPermissions = Permission::create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);
        $viewAssistanceApplications = Permission::create([
            'name' => 'view assistance applications',
            'guard_name' => 'web',
        ]);
        $viewFunds = Permission::create([
            'name' => 'view funds',
            'guard_name' => 'web',
        ]);
        $superAdminRole = Role::create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $fundManagerRole = Role::create([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $fundManagerRole->givePermissionTo($viewFunds);
        $superAdminRole->givePermissionTo($manageRoles, $manageSystemPermissions);
        $superAdmin = User::factory()->create(['email_verified_at' => now()]);
        $superAdmin->assignRole($superAdminRole);
        $fundManager = User::factory()->create(['email_verified_at' => now()]);
        $fundManager->assignRole($fundManagerRole);

        $this->actingAs($fundManager)
            ->get($this->roleRoute('role.dashboard', 'fund-manager'))
            ->assertOk()
            ->assertDontSee('Assistance Applications');

        $this->actingAs($superAdmin)
            ->put($this->roleRoute('role.roles.update', 'super-admin', [
                'role' => $fundManagerRole,
            ]), [
                'name' => 'fund-manager',
                'permissions' => [
                    $viewAssistanceApplications->getKey(),
                    $viewFunds->getKey(),
                ],
            ])
            ->assertRedirect($this->roleRoute('role.roles.index', 'super-admin'));

        $this->actingAs($fundManager)
            ->get($this->roleRoute('role.dashboard', 'fund-manager'))
            ->assertOk()
            ->assertSee('Assistance Applications')
            ->assertSee(route('role.financial-assistance-applications.review', [
                'roleSlug' => 'fund-manager',
            ]), false);

        $this->get(route('role.financial-assistance-applications.review', [
            'roleSlug' => 'fund-manager',
        ]))->assertOk();
    }

    public function test_role_management_rejects_permission_ids_from_another_guard(): void
    {
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $apiPermission = Permission::create(['name' => 'api.manage', 'guard_name' => 'api']);
        $managerRole = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($manageRoles);
        $manager = User::factory()->create();
        $manager->assignRole($managerRole);

        $this->actingAs($manager)
            ->post($this->roleRoute('role.roles.store', 'role-manager'), [
                'name' => 'invalid-guard-role',
                'permissions' => [(string) $apiPermission->id],
            ])
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('roles', [
            'name' => 'invalid-guard-role',
            'guard_name' => 'web',
        ]);
    }

    public function test_role_manager_cannot_grant_a_permission_they_do_not_have(): void
    {
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $managerRole = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($manageRoles);
        $manager = User::factory()->create();
        $manager->assignRole($managerRole);

        $this->actingAs($manager)
            ->post($this->roleRoute('role.roles.store', 'role-manager'), [
                'name' => 'escalated',
                'permissions' => [$manageUsers->id],
            ])
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('roles', ['name' => 'escalated', 'guard_name' => 'web']);
    }

    public function test_role_manager_cannot_edit_or_delete_roles_with_unheld_permissions(): void
    {
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $managerRole = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($manageRoles);
        $manager = User::factory()->create();
        $manager->assignRole($managerRole);
        $protectedRole = Role::create(['name' => 'user-manager', 'guard_name' => 'web']);
        $protectedRole->givePermissionTo($manageUsers);

        $this->actingAs($manager)
            ->get($this->roleRoute('role.roles.edit', 'role-manager', ['role' => $protectedRole]))
            ->assertForbidden();
        $this->delete($this->roleRoute('role.roles.destroy', 'role-manager', ['role' => $protectedRole]))
            ->assertForbidden();
        $this->assertDatabaseHas('roles', ['id' => $protectedRole->id]);
    }

    public function test_assigned_role_cannot_be_deleted_and_shows_a_validation_error(): void
    {
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $systemPermission = Permission::create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);
        $adminRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($manageRoles, $systemPermission);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $assignedRole = Role::create(['name' => 'assigned-role', 'guard_name' => 'web']);
        $account = User::factory()->create();
        $account->assignRole($assignedRole);
        $indexUrl = $this->roleRoute('role.roles.index', 'super-admin');

        $this->actingAs($admin)
            ->from($indexUrl)
            ->delete($this->roleRoute('role.roles.destroy', 'super-admin', ['role' => $assignedRole]))
            ->assertRedirect($indexUrl)
            ->assertSessionHasErrors('role');

        $this->get($indexUrl)
            ->assertOk()
            ->assertSeeText('This role is assigned to accounts or referenced by role applications and cannot be deleted.');

        $this->assertDatabaseHas('roles', ['id' => $assignedRole->getKey()]);
        $this->assertTrue($account->fresh()->hasRole($assignedRole));
    }

    public function test_role_name_is_preserved_in_immutable_activity_history_after_role_deletion(): void
    {
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $systemPermission = Permission::create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);
        $adminRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($manageRoles, $systemPermission);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $oldRole = Role::create(['name' => 'former-role', 'guard_name' => 'web']);
        $newRole = Role::create(['name' => 'current-role', 'guard_name' => 'web']);
        $account = User::factory()->create();
        $account->assignRole($oldRole);
        app(RoleAssignmentInterface::class)->replaceRole(
            $account,
            $newRole,
            ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            $admin
        );

        $indexUrl = $this->roleRoute('role.roles.index', 'super-admin');
        $this->actingAs($admin)
            ->from($indexUrl)
            ->delete($this->roleRoute('role.roles.destroy', 'super-admin', ['role' => $oldRole]))
            ->assertRedirect($indexUrl)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('roles', ['id' => $oldRole->getKey()]);
        $log = ActivityLog::query()
            ->where('subject_type', $account->getMorphClass())
            ->where('subject_id', $account->getKey())
            ->where('action', 'Role Assigned')
            ->firstOrFail();
        $this->assertSame($oldRole->name, $log->properties['old_role_name']);
        $this->assertSame($newRole->name, $log->properties['new_role_name']);
    }

    public function test_unused_role_can_be_deleted(): void
    {
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $systemPermission = Permission::create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);
        $adminRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($manageRoles, $systemPermission);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);
        $unusedRole = Role::create(['name' => 'unused-role', 'guard_name' => 'web']);

        $this->actingAs($admin)
            ->delete($this->roleRoute('role.roles.destroy', 'super-admin', ['role' => $unusedRole]))
            ->assertRedirect($this->roleRoute('role.roles.index', 'super-admin'));

        $this->assertDatabaseMissing('roles', ['id' => $unusedRole->getKey()]);
    }

    public function test_configured_default_role_cannot_be_deleted(): void
    {
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $systemPermission = Permission::create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);
        $adminRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($manageRoles, $systemPermission);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);
        $defaultRole = Role::query()->firstOrCreate([
            'name' => config('foundation.roles.default', 'user'),
            'guard_name' => 'web',
        ]);

        $this->actingAs($admin)
            ->from($this->roleRoute('role.roles.index', 'super-admin'))
            ->delete($this->roleRoute('role.roles.destroy', 'super-admin', ['role' => $defaultRole]))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', ['id' => $defaultRole->getKey()]);
    }

    public function test_user_manager_cannot_assign_roles_with_unheld_permissions(): void
    {
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $managerRole = Role::create(['name' => 'user-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($manageUsers);
        $manager = User::factory()->create();
        $manager->assignRole($managerRole);
        $elevatedRole = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $elevatedRole->givePermissionTo($manageRoles);

        $this->actingAs($manager)
            ->post($this->roleRoute('role.users.store', 'user-manager'), [
                'first_name' => 'New',
                'last_name' => 'Administrator',
                'email' => 'new-admin@example.test',
                'password' => 'password-123',
                'password_confirmation' => 'password-123',
                'roles' => [$elevatedRole->id],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'new-admin@example.test']);
    }

    public function test_user_manager_cannot_update_an_account_with_unheld_permissions(): void
    {
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $manageRoles = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $managerRole = Role::create(['name' => 'user-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($manageUsers);
        $manager = User::factory()->create();
        $manager->assignRole($managerRole);
        $protectedRole = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $protectedRole->givePermissionTo($manageRoles);
        $target = User::factory()->create();
        $target->assignRole($protectedRole);

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.edit', 'user-manager', ['user' => $target]))
            ->assertForbidden();
        $this->put($this->roleRoute('role.users.update', 'user-manager', ['user' => $target]), [
            'first_name' => $target->first_name,
            'last_name' => $target->last_name,
            'email' => $target->email,
            'password' => '',
            'password_confirmation' => '',
        ])->assertForbidden();
    }

    public function test_permission_manager_cannot_rename_a_permission_to_an_administrative_capability(): void
    {
        $managePermissions = Permission::create(['name' => 'manage permissions', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'permission-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($managePermissions);
        $manager = User::factory()->create();
        $manager->assignRole($role);
        $ordinaryPermission = Permission::create(['name' => 'content.review', 'guard_name' => 'web']);

        $this->actingAs($manager)
            ->put($this->roleRoute('role.permissions.update', 'permission-manager', ['permission' => $ordinaryPermission]), ['name' => 'manage users'])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('permissions', ['id' => $ordinaryPermission->id, 'name' => 'content.review']);
    }

    public function test_permission_changes_refresh_the_permission_registrar_cache(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->getPermissions();

        $permission = Permission::create([
            'name' => 'cache.refresh',
            'guard_name' => 'web',
        ]);

        $this->assertTrue(
            $registrar->getPermissions()->contains('name', $permission->name)
        );
    }

    public function test_profile_policy_restricts_access_to_the_owner(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->assertFalse($otherUser->can('view', $owner));
        $this->assertTrue($owner->can('view', $owner));

        $this->actingAs($otherUser)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee($otherUser->email);
    }
}
