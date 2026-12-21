<?php

namespace Tests\Feature;

use App\Contracts\RoleAssignmentInterface;
use App\Contracts\RoleAssignmentRepositoryInterface;
use App\Models\ActivityLog;
use App\Models\Donation;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\RoleRequestApplication;
use App\Models\RoleAssignmentChange;
use App\Models\User;
use App\Notifications\AssistanceAdminApprovedNotification;
use App\Notifications\FundManagerApprovedNotification;
use App\Notifications\RoleAssignmentUpdatedNotification;
use App\Services\RoleRequestApplicationService;
use App\Support\AdminDashboardAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class RoleAssignmentActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_role_assignment_does_not_create_an_activity_record(): void
    {
        $admin = $this->createSuperAdmin();
        $role = Role::query()->create(['name' => 'member', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        app(RoleAssignmentInterface::class)->replaceRole(
            $user,
            $role,
            ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            $admin
        );

        $this->assertDatabaseMissing('activity_logs', [
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->getKey(),
            'action' => 'Role Assigned',
        ]);
        $this->assertSame([$role->getKey()], $user->fresh()->roles()->pluck('roles.id')->all());
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_super_admin_can_directly_assign_staff_roles_without_pending_application(): void
    {
        $admin = $this->createSuperAdmin();
        $userRole = Role::query()->firstOrCreate(['name' => 'user', 'guard_name' => 'web']);

        foreach (['fund-manager', 'assistance-admin'] as $roleName) {
            $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $user = User::factory()->create();
            $user->assignRole($userRole);

            app(RoleAssignmentInterface::class)->assignRole(
                $user,
                $role,
                ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
                $admin
            );

            $this->assertSame([$role->getKey()], $user->fresh()->roles()->pluck('roles.id')->all());
            $this->assertDatabaseMissing('role_assignment_changes', [
                'user_id' => $user->getKey(),
            ]);

            $notification = $user->notifications()->firstOrFail();
            $this->assertSame('GET', $notification->data['action_method']);
            $this->assertStringStartsWith(
                route('role-assignment.refresh', ['user' => $user->getKey()]),
                $notification->data['action_url']
            );
            $this->assertStringContainsString('signature=', $notification->data['action_url']);
            $this->assertNull($notification->data['role_assignment_change_id']);
            $this->assertDatabaseHas('activity_logs', [
                'subject_type' => $user->getMorphClass(),
                'subject_id' => $user->getKey(),
                'action' => 'Role Assigned',
            ]);
        }

        $this->assertDatabaseCount('role_assignment_changes', 0);
    }

    public function test_only_the_notification_owner_can_confirm_a_pending_role_change(): void
    {
        $admin = $this->createSuperAdmin();
        $userRole = Role::query()->firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $fundManagerRole = Role::query()->firstOrCreate([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $fundManagerRole->givePermissionTo(
            Permission::query()->firstOrCreate([
                'name' => 'view funds',
                'guard_name' => 'web',
            ])
        );
        $user = User::factory()->create();
        $user->assignRole($userRole);

        $change = app(RoleAssignmentRepositoryInterface::class)
            ->createPendingRoleAssignmentChange(
                $user,
                $fundManagerRole,
                $userRole,
                $admin,
                [$userRole->getKey()]
            );

        $this->actingAs(User::factory()->create())
            ->post(route('role-assignment-changes.confirm', [
                'roleAssignmentChange' => $change->getKey(),
            ]))
            ->assertForbidden();

        $this->assertSame(
            [$userRole->getKey()],
            $user->fresh()->roles()->pluck('roles.id')->all()
        );
        $this->assertSame(
            RoleAssignmentChange::STATUS_PENDING,
            $change->fresh()->status
        );
    }

    public function test_pending_role_change_confirmation_assigns_role_and_logs_the_confirmer(): void
    {
        $admin = $this->createSuperAdmin();
        $userRole = Role::query()->create(['name' => 'user', 'guard_name' => 'web']);
        $fundManagerRole = Role::query()->create(['name' => 'fund-manager', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($userRole);
        $change = app(RoleAssignmentRepositoryInterface::class)
            ->createPendingRoleAssignmentChange(
                $user,
                $fundManagerRole,
                $userRole,
                $admin,
                [$userRole->getKey()]
            );

        $this->actingAs($user)
            ->post(route('role-assignment-changes.confirm', [
                'roleAssignmentChange' => $change->getKey(),
            ]))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame(
            [$fundManagerRole->getKey()],
            $user->fresh()->roles()->pluck('roles.id')->all()
        );
        $this->assertSame(
            RoleAssignmentChange::STATUS_CONFIRMED,
            $change->fresh()->status
        );
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->getKey(),
            'action' => 'Role Assigned',
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->getKey(),
        ]);
    }

    public function test_fund_manager_can_confirm_a_change_to_any_web_role_from_its_notification(): void
    {
        $admin = $this->createSuperAdmin();
        $fundManagerRole = Role::query()->create([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $targetRole = Role::query()->create([
            'name' => 'community-coordinator',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($fundManagerRole);

        $this->actingAs($admin)
            ->put(route('role.users.update', [
                'roleSlug' => 'super-admin',
                'user' => $user,
            ]), [
                'first_name' => 'Current',
                'last_name' => 'Manager',
                'email' => $user->email,
                'roles' => [$targetRole->getKey()],
            ])
            ->assertRedirect(route('role.users.show', [
                'roleSlug' => 'super-admin',
                'user' => $user,
            ]));

        $this->assertSame(
            [$fundManagerRole->getKey()],
            $user->fresh()->roles()->pluck('roles.id')->all()
        );

        $change = RoleAssignmentChange::query()
            ->where('user_id', $user->getKey())
            ->firstOrFail();
        $notification = $user->notifications()->firstOrFail();

        $this->assertSame(RoleAssignmentChange::STATUS_PENDING, $change->status);
        $this->assertSame($targetRole->getKey(), $change->target_role_id);
        $this->assertSame('POST', $notification->data['action_method']);
        $this->assertSame($change->getKey(), $notification->data['role_assignment_change_id']);

        $notification->markAsRead();
        $this->actingAs($user)
            ->delete(route('role.notifications.clear-read', ['roleSlug' => 'fund-manager']))
            ->assertRedirect(route('role.notifications.index', ['roleSlug' => 'fund-manager']))
            ->assertSessionHas('success', 'Read notifications cleared. Pending role changes were kept.');

        $this->assertDatabaseHas('notifications', ['id' => $notification->getKey()]);
        $this->assertSame(RoleAssignmentChange::STATUS_PENDING, $change->fresh()->status);

        $this->actingAs($user)
            ->get(route('role.notifications.index', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('Confirm role change')
            ->assertSee('Review role change')
            ->assertSee('Confirm to replace your current role.')
            ->assertDontSee('Clear read');

        $this->post($notification->data['action_url'])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame(
            [$targetRole->getKey()],
            $user->fresh()->roles()->pluck('roles.id')->all()
        );
        $this->assertSame(
            RoleAssignmentChange::STATUS_CONFIRMED,
            $change->fresh()->status
        );
        $this->assertSame(
            RoleAssignmentChange::STATUS_CONFIRMED,
            $notification->fresh()->data['role_assignment_status']
        );
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_assistance_admin_can_confirm_a_fund_manager_change_from_its_notification(): void
    {
        $admin = $this->createSuperAdmin();
        $assistanceAdminRole = Role::query()->firstOrCreate([
            'name' => 'assistance-admin',
            'guard_name' => 'web',
        ]);
        $fundManagerRole = Role::query()->firstOrCreate([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $fundManagerRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'view funds',
            'guard_name' => 'web',
        ]));
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($assistanceAdminRole);

        $this->actingAs($admin);
        app(\App\Services\users::class)->updateForAdministration($user, [
            'roles' => [$fundManagerRole->getKey()],
        ]);

        $this->assertSame(
            [$assistanceAdminRole->getKey()],
            $user->fresh()->roles()->pluck('roles.id')->all()
        );

        $change = RoleAssignmentChange::query()
            ->where('user_id', $user->getKey())
            ->firstOrFail();
        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)
            ->post($notification->data['action_url'])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame(
            [$fundManagerRole->getKey()],
            $user->fresh()->roles()->pluck('roles.id')->all()
        );

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('role.dashboard', ['roleSlug' => 'fund-manager']));

        $this->get(route('role.dashboard', ['roleSlug' => 'fund-manager']))
            ->assertOk();
        $this->assertSame(RoleAssignmentChange::STATUS_CONFIRMED, $change->fresh()->status);
    }

    public function test_replacing_a_pending_role_change_disables_its_old_notification_action(): void
    {
        $admin = $this->createSuperAdmin();
        $assistanceAdminRole = Role::query()->firstOrCreate([
            'name' => 'assistance-admin',
            'guard_name' => 'web',
        ]);
        $fundManagerRole = Role::query()->firstOrCreate([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $targetRole = Role::query()->create([
            'name' => 'community-coordinator',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($assistanceAdminRole);

        $roleUpdateRoute = route('role.users.update', [
            'roleSlug' => 'super-admin',
            'user' => $user,
        ]);
        $roleUpdateData = [
            'first_name' => 'Current',
            'last_name' => 'Manager',
            'email' => $user->email,
        ];

        $this->actingAs($admin)
            ->put($roleUpdateRoute, $roleUpdateData + [
                'roles' => [$fundManagerRole->getKey()],
            ])
            ->assertRedirect();
        $this->assertCount(1, $user->notifications()->get());
        $this->put($roleUpdateRoute, $roleUpdateData + [
            'roles' => [$targetRole->getKey()],
        ])->assertRedirect();

        $notifications = $user->notifications()->orderBy('id')->get();
        $this->assertCount(2, $notifications);
        $changes = RoleAssignmentChange::query()
            ->where('user_id', $user->getKey())
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $changes);
        $this->assertSame(
            RoleAssignmentChange::STATUS_SUPERSEDED,
            $changes[0]->status
        );
        $this->assertSame(RoleAssignmentChange::STATUS_PENDING, $changes[1]->status);
        $this->assertSame(
            [$assistanceAdminRole->getKey()],
            $user->fresh()->roles()->pluck('roles.id')->all()
        );

        $response = $this->actingAs($user)
            ->get(route('role.notifications.index', ['roleSlug' => 'assistance-admin']))
            ->assertOk();

        $this->assertSame(1, substr_count($response->getContent(), 'Review role change'));
    }

    public function test_pending_role_change_rejects_a_stale_role_snapshot(): void
    {
        $admin = $this->createSuperAdmin();
        $userRole = Role::query()->create(['name' => 'user', 'guard_name' => 'web']);
        $fundManagerRole = Role::query()->create(['name' => 'fund-manager', 'guard_name' => 'web']);
        $laterRole = Role::query()->create(['name' => 'later-role', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($userRole);
        $change = app(RoleAssignmentRepositoryInterface::class)
            ->createPendingRoleAssignmentChange(
                $user,
                $fundManagerRole,
                $userRole,
                $admin,
                [$userRole->getKey()]
            );
        $user->syncRoles([$laterRole]);

        try {
            app(RoleAssignmentInterface::class)->confirmRoleAssignmentChange($user, $change);
            $this->fail('A pending assignment with a stale role snapshot must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'The existing role changed before this assignment could be confirmed.',
                $exception->errors()['role_change'][0]
            );
        }

        $this->assertSame([$laterRole->getKey()], $user->fresh()->roles()->pluck('roles.id')->all());
        $this->assertSame(RoleAssignmentChange::STATUS_PENDING, $change->fresh()->status);
    }

    public function test_role_application_submission_and_decision_supersede_legacy_confirmations(): void
    {
        $userRole = Role::query()->create(['name' => 'user', 'guard_name' => 'web']);
        $fundManagerRole = Role::query()->create(['name' => 'fund-manager', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($userRole);

        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'status',
            'name' => 'Status',
            'is_active' => true,
        ]);
        $statuses = collect([
            'pending' => 'Pending',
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
        $reviewer = $this->createSuperAdmin();
        $reviewer->roles()->firstOrFail()->givePermissionTo(
            Permission::query()->create([
                'name' => 'review role applications',
                'guard_name' => 'web',
            ])
        );
        $change = app(RoleAssignmentRepositoryInterface::class)
            ->createPendingRoleAssignmentChange(
                $user,
                $fundManagerRole,
                $userRole,
                $reviewer,
                [$userRole->getKey()]
            );

        $application = app(RoleRequestApplicationService::class)->submit($user, [
            'role' => 'fund-manager',
            'request_reason' => 'I have experience managing a community program.',
        ]);

        $this->assertSame(RoleAssignmentChange::STATUS_SUPERSEDED, $change->fresh()->status);

        app(RoleRequestApplicationService::class)->reject(
            (int) $application->getKey(),
            $reviewer,
            'Please provide additional details.'
        );

        try {
            app(RoleAssignmentInterface::class)->confirmRoleAssignmentChange($user, $change);
            $this->fail('A legacy confirmation must not remain actionable after an application decision.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'This role assignment change is no longer pending.',
                $exception->errors()['role_change'][0]
            );
        }

        $this->assertSame(
            [$userRole->getKey()],
            $user->fresh()->roles()->pluck('roles.id')->all()
        );
        $this->assertSame($statuses['rejected']->getKey(), $application->fresh()->status_id);
    }

    public function test_successive_direct_staff_assignments_replace_the_previous_role(): void
    {
        $admin = $this->createSuperAdmin();
        $userRole = Role::query()->firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $fundManagerRole = Role::query()->firstOrCreate([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $fundManagerRole->givePermissionTo(
            Permission::query()->firstOrCreate([
                'name' => 'view funds',
                'guard_name' => 'web',
            ])
        );
        $assistanceAdminRole = Role::query()->firstOrCreate([
            'name' => 'assistance-admin',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($userRole);

        app(RoleAssignmentInterface::class)->syncRoles(
            $user,
            [$fundManagerRole],
            ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            $admin
        );
        $this->assertSame([$fundManagerRole->getKey()], $user->fresh()->roles()->pluck('roles.id')->all());

        app(RoleAssignmentInterface::class)->syncRoles(
            $user,
            [$assistanceAdminRole],
            ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            $admin
        );

        $this->assertSame(
            [$assistanceAdminRole->getKey()],
            $user->fresh()->roles()->pluck('roles.id')->all()
        );
        $this->assertDatabaseCount('role_assignment_changes', 0);
    }

    public function test_low_level_repository_allows_staff_assignment_without_pending_application(): void
    {
        $admin = $this->createSuperAdmin();
        $userRole = Role::query()->firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $repository = app(RoleAssignmentRepositoryInterface::class);

        foreach (['fund-manager', 'assistance-admin'] as $roleName) {
            $staffRole = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $user = User::factory()->create();
            $user->assignRole($userRole);

            $repository->assignRole($user, $staffRole);
            $this->assertTrue($user->fresh()->hasRole($staffRole));

            $repository->syncRoles($user, [$staffRole]);
            $this->assertSame([$staffRole->getKey()], $user->fresh()->roles()->pluck('roles.id')->all());
        }
    }

    public function test_low_level_repository_blocks_staff_assignment_with_pending_application(): void
    {
        $admin = $this->createSuperAdmin();
        $userRole = Role::query()->firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $fundManagerRole = Role::query()->firstOrCreate(['name' => 'fund-manager', 'guard_name' => 'web']);
        $repository = app(RoleAssignmentRepositoryInterface::class);
        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'conditional-direct-status',
            'name' => 'Conditional Direct Status',
            'is_active' => true,
        ]);
        $pendingStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $statusCategory->getKey(),
            'key' => 'pending',
            'value' => 'Pending',
            'label' => 'Pending',
            'is_active' => true,
        ]);
        $user = User::factory()->create();
        $user->assignRole($userRole);
        RoleRequestApplication::query()->create([
            'user_id' => $user->getKey(),
            'requested_role_id' => $fundManagerRole->getKey(),
            'status_id' => $pendingStatus->getKey(),
            'request_reason' => 'Direct assignment must wait for this application review.',
        ]);

        try {
            $repository->assignRole($user, $fundManagerRole);
            $this->fail('The repository must block staff assignment while an application is pending.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Direct staff-role assignment is blocked while this user has a pending role application.',
                $exception->errors()['roles'][0]
            );
        }

        try {
            $repository->syncRoles($user, [$fundManagerRole]);
            $this->fail('The repository must block staff synchronization while an application is pending.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Direct staff-role assignment is blocked while this user has a pending role application.',
                $exception->errors()['roles'][0]
            );
        }

        $this->assertSame([$userRole->getKey()], $user->fresh()->roles()->pluck('roles.id')->all());
        $this->assertTrue(AdminDashboardAccess::isSuperAdmin($admin));
    }

    public function test_direct_staff_assignment_is_allowed_after_approved_or_rejected_application(): void
    {
        $admin = $this->createSuperAdmin();
        $userRole = Role::query()->firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $fundManagerRole = Role::query()->firstOrCreate(['name' => 'fund-manager', 'guard_name' => 'web']);
        $assistanceAdminRole = Role::query()->firstOrCreate(['name' => 'assistance-admin', 'guard_name' => 'web']);
        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'conditional-direct-status',
            'name' => 'Conditional Direct Status',
            'is_active' => true,
        ]);
        $statuses = collect([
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

        foreach (['approved', 'rejected'] as $statusKey) {
            $user = User::factory()->create();
            $user->assignRole($userRole);
            RoleRequestApplication::query()->create([
                'user_id' => $user->getKey(),
                'requested_role_id' => $fundManagerRole->getKey(),
                'status_id' => $statuses[$statusKey]->getKey(),
                'request_reason' => "A {$statusKey} application allows direct assignment afterward.",
                'previous_roles' => [['id' => $userRole->getKey(), 'name' => 'user']],
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
            ]);

            app(RoleAssignmentInterface::class)->assignRole(
                $user,
                $assistanceAdminRole,
                ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
                $admin
            );

            $this->assertTrue($user->fresh()->hasRole($assistanceAdminRole));
            $this->assertFalse($user->fresh()->hasRole($fundManagerRole));
            $this->assertFalse($user->fresh()->hasRole($userRole));
            $this->assertCount(1, $user->fresh()->roles);
        }

        $this->assertTrue(AdminDashboardAccess::isSuperAdmin($admin));
    }

    public function test_direct_staff_role_replacement_replaces_the_existing_staff_role(): void
    {
        $admin = $this->createSuperAdmin();
        $fundManagerRole = Role::query()->firstOrCreate([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $assistanceAdminRole = Role::query()->firstOrCreate([
            'name' => 'assistance-admin',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($fundManagerRole);

        app(RoleAssignmentInterface::class)->assignRole(
            $user,
            $assistanceAdminRole,
            ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            $admin
        );

        $this->assertSame(
            [$assistanceAdminRole->getKey()],
            $user->fresh()->roles()->pluck('roles.id')->all()
        );
        $this->assertDatabaseMissing('role_assignment_changes', [
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_direct_sync_replaces_other_roles_when_the_staff_role_is_already_assigned(): void
    {
        $admin = $this->createSuperAdmin();
        $userRole = Role::query()->create(['name' => 'user', 'guard_name' => 'web']);
        $fundManagerRole = Role::query()->create(['name' => 'fund-manager', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole([$userRole, $fundManagerRole]);

        app(RoleAssignmentInterface::class)->syncRoles(
            $user,
            [$fundManagerRole],
            ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            $admin
        );

        $this->assertSame(
            [$fundManagerRole->getKey()],
            $user->fresh()->roles()->pluck('roles.id')->all()
        );
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'Role Removed',
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->getKey(),
        ]);
    }

    public function test_single_role_direct_assignment_shows_the_reauthentication_dialog(): void
    {
        $admin = $this->createSuperAdmin();
        $userRole = Role::query()->firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $newRole = Role::query()->create(['name' => 'custom-manager', 'guard_name' => 'web']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($userRole);

        app(RoleAssignmentInterface::class)->syncRoles(
            $user,
            [$newRole],
            ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            $admin
        );

        $notification = $user->notifications()->firstOrFail();
        $this->assertSame([$newRole->getKey()], $user->fresh()->roles()->pluck('roles.id')->all());
        $this->assertSame(RoleAssignmentUpdatedNotification::class, $notification->type);
        $this->assertStringContainsString('Added: Custom Manager.', $notification->data['message']);
        $this->assertStringContainsString('Removed: User.', $notification->data['message']);
        $this->assertSame('GET', $notification->data['action_method']);
        $this->assertStringStartsWith(
            route('role-assignment.refresh', ['user' => $user->getKey()]),
            $notification->data['action_url']
        );
        $this->assertStringContainsString('signature=', $notification->data['action_url']);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('View action')
            ->assertSee('Log in to your updated account')
            ->assertSee('Your role assignments have changed. Log out and log in again to refresh your access.')
            ->assertSee('href="'.$notification->data['action_url'].'"', false)
            ->assertDontSee('name="reauthenticate" value="1"', false);

        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)
            ->get($notification->data['action_url'])
            ->assertForbidden();

        $this->actingAs($user)
            ->get($notification->data['action_url'])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_direct_staff_assignment_switches_to_the_replacement_workspace(): void
    {
        $admin = $this->createSuperAdmin();
        $fundManagerRole = Role::query()->firstOrCreate([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $fundManagerRole->givePermissionTo(
            Permission::query()->firstOrCreate([
                'name' => 'view funds',
                'guard_name' => 'web',
            ])
        );
        $assistanceAdminRole = Role::query()->firstOrCreate([
            'name' => 'assistance-admin',
            'guard_name' => 'web',
        ]);
        $assistanceAdminRole->givePermissionTo(
            Permission::query()->firstOrCreate([
                'name' => 'manage master data',
                'guard_name' => 'web',
            ])
        );
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($fundManagerRole);

        app(RoleAssignmentInterface::class)->syncRoles(
            $user,
            [$assistanceAdminRole],
            ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            $admin
        );

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'fund-manager']))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'assistance-admin']))
            ->assertOk();

        $this->get(route('role.notifications.index', ['roleSlug' => 'assistance-admin']))
            ->assertOk();
    }

    public function test_direct_assignment_rejects_more_than_one_active_role(): void
    {
        $admin = $this->createSuperAdmin();
        $userRole = Role::query()->firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $fundManagerRole = Role::query()->firstOrCreate(['name' => 'fund-manager', 'guard_name' => 'web']);
        $assistanceAdminRole = Role::query()->firstOrCreate(['name' => 'assistance-admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($userRole);

        try {
            app(RoleAssignmentInterface::class)->syncRoles(
                $user,
                [$fundManagerRole, $assistanceAdminRole],
                ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
                $admin
            );
            $this->fail('A direct assignment with multiple roles should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Only one role can be directly assigned at a time.',
                $exception->errors()['roles'][0]
            );
        }

        $this->assertSame([$userRole->getKey()], $user->fresh()->roles()->pluck('roles.id')->all());
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_failed_activity_log_insert_rolls_back_role_replacement(): void
    {
        $admin = $this->createSuperAdmin();
        $oldRole = Role::query()->create(['name' => 'member', 'guard_name' => 'web']);
        $newRole = Role::query()->create(['name' => 'custom-manager', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($oldRole);

        $shouldFail = true;
        ActivityLog::creating(static function () use (&$shouldFail): void {
            if ($shouldFail) {
                $shouldFail = false;
                throw new RuntimeException('Simulated activity-log insert failure.');
            }
        });

        try {
            app(RoleAssignmentInterface::class)->replaceRole(
                $user,
                $newRole,
                ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
                $admin
            );
            $this->fail('A failed activity-log insert must abort the role replacement.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated activity-log insert failure.', $exception->getMessage());
        }

        $this->assertSame([$oldRole->getKey()], $user->fresh()->roles()->pluck('roles.id')->all());
        $this->assertDatabaseMissing('activity_logs', [
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->getKey(),
            'action' => 'Role Assigned',
        ]);
    }

    public function test_direct_role_replacement_requires_a_super_admin_actor(): void
    {
        $actor = User::factory()->create();
        $oldRole = Role::query()->create(['name' => 'member', 'guard_name' => 'web']);
        $newRole = Role::query()->create(['name' => 'staff', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($oldRole);

        try {
            app(RoleAssignmentInterface::class)->replaceRole(
                $user,
                $newRole,
                ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
                $actor
            );
            $this->fail('An ordinary user must not directly change roles.');
        } catch (AuthorizationException) {
            $this->assertSame([$oldRole->getKey()], $user->fresh()->roles()->pluck('roles.id')->all());
        }
    }

    public function test_role_change_activity_is_structured_read_only_and_admin_only(): void
    {
        $admin = $this->createSuperAdmin();
        $firstRole = Role::query()->create(['name' => 'role-alpha', 'guard_name' => 'web']);
        $secondRole = Role::query()->create(['name' => 'role-beta', 'guard_name' => 'web']);
        $thirdRole = Role::query()->create(['name' => 'role-gamma', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($firstRole);
        $assignment = app(RoleAssignmentInterface::class);
        $assignment->replaceRole(
            $user,
            $secondRole,
            ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            $admin,
            'First change reason.'
        );
        $assignment->replaceRole(
            $user,
            $thirdRole,
            ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            $admin,
            'Second change reason.'
        );

        $logs = ActivityLog::query()
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->getKey())
            ->where('action', 'Role Assigned')
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $logs);
        $this->assertSame([
            'old_role_id' => $secondRole->getKey(),
            'old_role_name' => $secondRole->name,
            'new_role_id' => $thirdRole->getKey(),
            'new_role_name' => $thirdRole->name,
            'change_type' => ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            'reason' => 'Second change reason.',
            'role_id' => $thirdRole->getKey(),
            'role_name' => $thirdRole->name,
        ], $logs->last()->properties);

        $this->actingAs($admin)
            ->get(route('role.users.show', ['roleSlug' => 'super-admin', 'user' => $user]))
            ->assertOk()
            ->assertSee('Role history')
            ->assertSee('Role Alpha')
            ->assertSee('Role Beta')
            ->assertSee('Role Gamma')
            ->assertSee('Direct Assignment')
            ->assertSee($admin->name)
            ->assertSeeInOrder(['Second change reason.', 'First change reason.'])
            ->assertDontSee('Edit history')
            ->assertDontSee('Delete history');

        $log = $logs->last();
        $originalDescription = $log->description;
        try {
            $log->update(['description' => 'Changed']);
            $this->fail('Activity history must not be editable.');
        } catch (\LogicException) {
            $this->assertDatabaseHas('activity_logs', [
                'id' => $log->getKey(),
                'description' => $originalDescription,
            ]);
        }

        $manager = $this->createUserManager();
        $this->actingAs($manager)
            ->get(route('role.users.show', ['roleSlug' => 'user-manager', 'user' => $user]))
            ->assertOk()
            ->assertDontSee('Role history')
            ->assertDontSee('Second change reason.');

        $this->actingAs(User::factory()->create())
            ->get(route('role.users.show', ['roleSlug' => 'user-manager', 'user' => $user]))
            ->assertForbidden();
    }

    public function test_legacy_cleanup_removes_only_the_verified_pair_and_logs_the_repair(): void
    {
        $this->dropSingleRoleIndexForLegacyFixture();
        $admin = $this->createSuperAdmin();
        $roleToKeep = Role::query()->create(['name' => 'verified-current', 'guard_name' => 'web']);
        $roleToRemove = Role::query()->create(['name' => 'duplicate-legacy', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($roleToKeep);
        DB::table('model_has_roles')->insert([
            'role_id' => $roleToRemove->getKey(),
            'model_type' => $user->getMorphClass(),
            'model_id' => $user->getKey(),
        ]);

        app(RoleAssignmentInterface::class)->cleanupLegacyDuplicateRole(
            $user,
            $roleToRemove,
            $roleToKeep,
            $admin,
            'Approved cleanup: retain the verified current role.'
        );

        $this->assertSame([$roleToKeep->getKey()], $user->fresh()->roles()->pluck('roles.id')->all());
        $log = ActivityLog::query()
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->getKey())
            ->where('action', 'Legacy Role Cleanup')
            ->firstOrFail();
        $this->assertSame($admin->getKey(), $log->user_id);
        $this->assertSame($roleToRemove->getKey(), $log->properties['old_role_id']);
        $this->assertSame($roleToRemove->name, $log->properties['old_role_name']);
        $this->assertSame($roleToKeep->getKey(), $log->properties['new_role_id']);
        $this->assertSame($roleToKeep->name, $log->properties['new_role_name']);
        $this->assertSame(ActivityLog::ROLE_CHANGE_LEGACY_CLEANUP, $log->properties['change_type']);
    }

    public function test_legacy_cleanup_refuses_an_unexpected_role_set_without_changes(): void
    {
        $this->dropSingleRoleIndexForLegacyFixture();
        $admin = $this->createSuperAdmin();
        $roleToKeep = Role::query()->create(['name' => 'verified-current', 'guard_name' => 'web']);
        $roleToRemove = Role::query()->create(['name' => 'duplicate-legacy', 'guard_name' => 'web']);
        $unexpectedRole = Role::query()->create(['name' => 'unexpected-role', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($roleToKeep);
        DB::table('model_has_roles')->insert([
            [
                'role_id' => $roleToRemove->getKey(),
                'model_type' => $user->getMorphClass(),
                'model_id' => $user->getKey(),
            ],
            [
                'role_id' => $unexpectedRole->getKey(),
                'model_type' => $user->getMorphClass(),
                'model_id' => $user->getKey(),
            ],
        ]);

        try {
            app(RoleAssignmentInterface::class)->cleanupLegacyDuplicateRole(
                $user,
                $roleToRemove,
                $roleToKeep,
                $admin,
                'This cleanup must not run for an unexpected role set.'
            );
            $this->fail('Cleanup must require the exact verified role pair.');
        } catch (ValidationException) {
            $this->assertCount(3, $user->fresh()->roles);
            $this->assertDatabaseMissing('activity_logs', [
                'subject_type' => $user->getMorphClass(),
                'subject_id' => $user->getKey(),
                'action' => 'Legacy Role Cleanup',
            ]);
        }
    }

    public function test_legacy_cleanup_requires_a_super_admin_actor(): void
    {
        $roleToKeep = Role::query()->create(['name' => 'verified-current', 'guard_name' => 'web']);
        $roleToRemove = Role::query()->create(['name' => 'duplicate-legacy', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($roleToKeep);
        $ordinaryActor = User::factory()->create();

        try {
            app(RoleAssignmentInterface::class)->cleanupLegacyDuplicateRole(
                $user,
                $roleToRemove,
                $roleToKeep,
                $ordinaryActor,
                'Unauthorized cleanup attempt.'
            );
            $this->fail('Legacy cleanup must be restricted to Super Admins.');
        } catch (AuthorizationException) {
            $this->assertSame([$roleToKeep->getKey()], $user->fresh()->roles()->pluck('roles.id')->all());
            $this->assertDatabaseMissing('activity_logs', [
                'subject_type' => $user->getMorphClass(),
                'subject_id' => $user->getKey(),
                'action' => 'Legacy Role Cleanup',
            ]);
        }
    }

    public function test_failed_legacy_cleanup_log_rolls_back_role_removal(): void
    {
        $this->dropSingleRoleIndexForLegacyFixture();
        $admin = $this->createSuperAdmin();
        $roleToKeep = Role::query()->create(['name' => 'verified-current', 'guard_name' => 'web']);
        $roleToRemove = Role::query()->create(['name' => 'duplicate-legacy', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($roleToKeep);
        DB::table('model_has_roles')->insert([
            'role_id' => $roleToRemove->getKey(),
            'model_type' => $user->getMorphClass(),
            'model_id' => $user->getKey(),
        ]);

        $shouldFail = true;
        ActivityLog::creating(static function () use (&$shouldFail): void {
            if ($shouldFail) {
                $shouldFail = false;
                throw new RuntimeException('Simulated cleanup log failure.');
            }
        });

        try {
            app(RoleAssignmentInterface::class)->cleanupLegacyDuplicateRole(
                $user,
                $roleToRemove,
                $roleToKeep,
                $admin,
                'Verified legacy cleanup.'
            );
            $this->fail('A failed cleanup log must restore the duplicate role.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated cleanup log failure.', $exception->getMessage());
        }

        $this->assertCount(2, $user->fresh()->roles);
        $this->assertDatabaseMissing('activity_logs', [
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->getKey(),
            'action' => 'Legacy Role Cleanup',
        ]);
    }

    public function test_role_replacement_preserves_donation_and_assistance_records(): void
    {
        $admin = $this->createSuperAdmin();
        $oldRole = Role::query()->create(['name' => 'member', 'guard_name' => 'web']);
        $newRole = Role::query()->create(['name' => 'custom-manager', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($oldRole);
        $project = Project::factory()->create();
        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'role-change-test-status',
            'name' => 'Role Change Test Status',
            'is_active' => true,
        ]);
        $status = MasterDataItem::query()->create([
            'master_data_category_id' => $statusCategory->getKey(),
            'key' => 'pending',
            'value' => 'Pending',
            'label' => 'Pending',
            'is_active' => true,
        ]);
        $donation = Donation::query()->create([
            'user_id' => $user->getKey(),
            'project_id' => $project->getKey(),
            'amount' => 50,
            'status_id' => $status->getKey(),
        ]);
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => $user->getKey(),
            'status_id' => $status->getKey(),
            'requested_amount' => 100,
            'contact_phone' => '555-0100',
            'home_address' => '1 Example Road',
            'family_member_count' => 2,
            'reason' => 'Application record should be preserved.',
        ]);

        app(RoleAssignmentInterface::class)->replaceRole(
            $user,
            $newRole,
            ActivityLog::ROLE_CHANGE_DIRECT_ASSIGNMENT,
            $admin
        );

        $this->assertDatabaseHas('donations', [
            'id' => $donation->getKey(),
            'user_id' => $user->getKey(),
            'project_id' => $project->getKey(),
        ]);
        $this->assertDatabaseHas('financial_assistance_applications', [
            'id' => $application->getKey(),
            'user_id' => $user->getKey(),
            'project_id' => $project->getKey(),
        ]);
    }

    public function test_edit_form_selects_one_current_role_and_keeps_history(): void
    {
        $user = User::factory()->create();
        $firstRole = Role::query()->create(['name' => 'role-alpha', 'guard_name' => 'web']);
        $secondRole = Role::query()->create(['name' => 'role-beta', 'guard_name' => 'web']);
        $thirdRole = Role::query()->create(['name' => 'role-gamma', 'guard_name' => 'web']);
        $fourthRole = Role::query()->create(['name' => 'role-delta', 'guard_name' => 'web']);
        $user->setRelation('roles', new EloquentCollection([$firstRole, $secondRole]));

        $html = view('users._form', [
            'canAssignRoles' => true,
            'errors' => new ViewErrorBag,
            'roles' => new EloquentCollection([$firstRole, $secondRole, $thirdRole, $fourthRole]),
            'user' => $user,
        ])->render();

        $this->assertStringContainsString('<select id="roles" name="roles[]"', $html);
        $this->assertSame(0, substr_count($html, 'type="checkbox" name="roles[]"'));
        $this->assertStringNotContainsString('value="'.$firstRole->id.'" selected', $html);
        $this->assertStringNotContainsString('value="'.$secondRole->id.'" selected', $html);
        $this->assertStringContainsString('Role Alpha', $html);
        $this->assertStringContainsString('Role Beta', $html);
        $this->assertStringContainsString('Role Gamma', $html);
        $this->assertStringContainsString('Role Delta', $html);
        $this->assertStringContainsString('Select one current role.', $html);
        $this->assertStringContainsString('Choose the one to keep; the others will be recorded in role history.', $html);
        $this->assertStringContainsString('name="roles_present"', $html);

        $user->setRelation('roles', new EloquentCollection([$firstRole]));
        $singleRoleHtml = view('users._form', [
            'canAssignRoles' => true,
            'errors' => new ViewErrorBag,
            'roles' => new EloquentCollection([$firstRole, $secondRole]),
            'user' => $user,
        ])->render();

        $this->assertStringContainsString('value="'.$firstRole->id.'" selected', $singleRoleHtml);
    }

    private function createSuperAdmin(): User
    {
        $permissions = collect([
            'manage users',
            'manage system permissions',
            'view activity logs',
        ])->map(fn (string $name) => Permission::query()->create([
            'name' => $name,
            'guard_name' => 'web',
        ]));
        $role = Role::query()->create(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->syncPermissions($permissions);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        return $admin;
    }

    private function createUserManager(): User
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage users',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->create(['name' => 'user-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $manager = User::factory()->create();
        $manager->assignRole($role);

        return $manager;
    }

    private function dropSingleRoleIndexForLegacyFixture(): void
    {
        $indexExists = collect(Schema::getIndexes('model_has_roles'))
            ->contains(fn (array $index): bool => $index['name'] === 'model_has_roles_one_role_per_model_unique');

        if ($indexExists) {
            Schema::table('model_has_roles', function (Blueprint $table): void {
                $table->dropUnique('model_has_roles_one_role_per_model_unique');
            });
        }
    }
}
