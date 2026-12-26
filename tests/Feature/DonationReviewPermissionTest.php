<?php

namespace Tests\Feature;

use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\AssistanceDisbursementService;
use App\Services\Donations;
use App\Services\FinancialAssistanceApplicationService;
use Database\Seeders\FoundationRbacSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DonationReviewPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_foundation_rbac_seeder_preserves_manage_own_profile_for_each_role(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        foreach (['fund-manager', 'assistant-admin', 'user'] as $roleName) {
            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->firstOrFail();

            $this->assertTrue($role->hasPermissionTo('manage own profile'));
        }

        $superAdmin = Role::query()
            ->where('name', 'super-admin')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $this->assertTrue($superAdmin->hasPermissionTo('manage system permissions'));
        $this->assertTrue($superAdmin->hasPermissionTo('manage disbursements'));
    }

    public function test_foundation_rbac_seeder_removes_disbursement_permission_from_custom_roles(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $customRole = Role::query()->create([
            'name' => 'custom-fund-role',
            'guard_name' => 'web',
        ]);
        $customRole->givePermissionTo(
            Permission::query()->where('name', 'manage disbursements')->firstOrFail(),
            Permission::query()->where('name', 'view funds')->firstOrFail()
        );

        $this->seed(FoundationRbacSeeder::class);

        $this->assertFalse($customRole->fresh()->hasPermissionTo('manage disbursements'));
        $this->assertTrue($customRole->fresh()->hasPermissionTo('view funds'));
        foreach (['super-admin', 'fund-manager'] as $roleName) {
            $this->assertTrue(
                Role::query()->where('name', $roleName)->firstOrFail()
                    ->hasPermissionTo('manage disbursements')
            );
        }
    }

    public function test_direct_permission_cleanup_is_limited_to_users_and_preserves_role_permissions(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $fundManager = Role::query()->where('name', 'fund-manager')->firstOrFail();
        $assistanceAdmin = Role::query()->where('name', 'assistant-admin')->firstOrFail();
        $assistanceAdmin->update(['name' => 'assistance-admin']);
        $staff = User::factory()->create();
        $staff->assignRole($fundManager);

        $removedMemberPermissionNames = [
            'donate',
            'view own donations',
            'submit assistance applications',
            'view own assistance applications',
            'view own payments',
        ];
        $removedMemberPermissions = Permission::query()
            ->whereIn('name', $removedMemberPermissionNames)
            ->get();

        foreach ($removedMemberPermissions as $permission) {
            $staff->givePermissionTo($permission);
            $fundManager->givePermissionTo($permission);
            $assistanceAdmin->givePermissionTo($permission);
        }

        $manageOwnProfile = Permission::query()
            ->where('name', 'manage own profile')
            ->firstOrFail();
        $staff->givePermissionTo($manageOwnProfile);

        $this->assertTrue($fundManager->fresh()->hasPermissionTo('manage own profile'));
        $this->assertTrue($assistanceAdmin->fresh()->hasPermissionTo('manage own profile'));

        $fundManager->givePermissionTo(
            Permission::query()->where('name', 'verify payments')->firstOrFail()
        );
        $assistanceAdmin->givePermissionTo(
            Permission::query()->where('name', 'review assistance applications')->firstOrFail()
        );

        $normalUser = User::factory()->create();
        $normalRole = Role::query()->where('name', 'user')->firstOrFail();
        $normalUser->assignRole($normalRole);

        $crossModelType = 'App\\\\Models\\\\AuditOnlyModel';
        foreach ($removedMemberPermissions as $permission) {
            DB::table('model_has_permissions')->insertOrIgnore([
                'permission_id' => $permission->getKey(),
                'model_type' => $crossModelType,
                'model_id' => 987654,
            ]);
        }
        DB::table('model_has_permissions')->insertOrIgnore([
            'permission_id' => $manageOwnProfile->getKey(),
            'model_type' => $crossModelType,
            'model_id' => 987654,
        ]);

        $migration = require database_path(
            'migrations/2026_12_19_172000_cleanup_staff_member_permission_assignments.php'
        );
        $migration->up();
        $directPermissionCleanup = require database_path(
            'migrations/2026_12_20_203000_remove_user_direct_permission_assignments.php'
        );
        $directPermissionCleanup->up();

        foreach ([$fundManager, $assistanceAdmin] as $staffRole) {
            $this->assertTrue(
                $staffRole->fresh()->hasPermissionTo('manage own profile')
            );
        }

        foreach ($removedMemberPermissions as $permission) {
            $this->assertDatabaseMissing('role_has_permissions', [
                'role_id' => $fundManager->getKey(),
                'permission_id' => $permission->getKey(),
            ]);
            $this->assertDatabaseMissing('role_has_permissions', [
                'role_id' => $assistanceAdmin->getKey(),
                'permission_id' => $permission->getKey(),
            ]);
            $this->assertDatabaseMissing('model_has_permissions', [
                'permission_id' => $permission->getKey(),
                'model_type' => User::class,
                'model_id' => $staff->getKey(),
            ]);
        }

        foreach ($removedMemberPermissions as $permission) {
            $this->assertDatabaseHas('role_has_permissions', [
                'role_id' => $normalRole->getKey(),
                'permission_id' => $permission->getKey(),
            ]);
        }

        $this->assertDatabaseMissing('model_has_permissions', [
            'permission_id' => $manageOwnProfile->getKey(),
            'model_type' => User::class,
            'model_id' => $staff->getKey(),
        ]);
        $this->assertDatabaseMissing('model_has_permissions', [
            'model_type' => User::class,
            'model_id' => $staff->getKey(),
        ]);

        foreach ($removedMemberPermissions as $permission) {
            $this->assertDatabaseHas('model_has_permissions', [
                'permission_id' => $permission->getKey(),
                'model_type' => $crossModelType,
                'model_id' => 987654,
            ]);
        }
        $this->assertDatabaseHas('model_has_permissions', [
            'permission_id' => $manageOwnProfile->getKey(),
            'model_type' => $crossModelType,
            'model_id' => 987654,
        ]);

        $this->assertTrue($fundManager->fresh()->hasPermissionTo('verify payments'));
        $this->assertTrue($fundManager->fresh()->hasPermissionTo('manage disbursements'));
        $this->assertTrue($assistanceAdmin->fresh()->hasPermissionTo('review assistance applications'));
        $this->assertTrue($normalUser->fresh()->hasPermissionTo('donate'));
        $this->assertTrue($normalUser->fresh()->hasPermissionTo('manage own profile'));

        $superAdmin = Role::query()->where('name', 'super-admin')->firstOrFail();
        $this->assertTrue($superAdmin->fresh()->hasPermissionTo('manage disbursements'));
    }

    public function test_staff_roles_cannot_use_member_donation_and_assistance_actions(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $project = Project::factory()->withStatus('active')->create([
            'start_date' => today()->subDay(),
            'end_date' => today()->addMonth(),
            'application_start_date' => today()->subDay(),
            'application_deadline' => today()->addDay(),
        ]);

        foreach (['fund-manager', 'assistant-admin'] as $roleName) {
            $role = Role::query()->where('name', $roleName)->firstOrFail();
            $staff = User::factory()->create();
            $staff->assignRole($role);

            $this->actingAs($staff);

            $this->assertFalse($staff->can('donate'));
            $this->assertFalse($staff->can('view own donations'));
            $this->assertFalse($staff->can('submit assistance applications'));

            $this->get(route('donations.create', $project))->assertForbidden();
            $this->get(route('donations.mine'))->assertForbidden();
            $this->get(route('financial-assistance-applications.create', $project))
                ->assertForbidden();

            $this->post(route('donations.pledge', $project), [
                'amount' => 1000,
                'payment_method' => 'cash',
            ])->assertForbidden();

            $this->post(route('financial-assistance-applications.store', $project), [
                'requested_amount' => 1000,
                'contact_phone' => '555-0100',
                'home_address' => '1 Example Street',
                'family_member_count' => 2,
                'reason' => 'Emergency family support.',
            ])->assertForbidden();

            try {
                app(Donations::class)->store($staff, $project, [
                    'amount' => 1000,
                    'payment_method' => 'cash',
                ]);
                $this->fail('Staff accounts must not donate through service methods.');
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }

            try {
                app(FinancialAssistanceApplicationService::class)->submit(
                    $staff,
                    $project->getKey(),
                    [
                        'requested_amount' => 1000,
                        'contact_phone' => '555-0100',
                        'home_address' => '1 Example Street',
                        'family_member_count' => 2,
                        'reason' => 'Emergency family support.',
                    ]
                );
                $this->fail('Staff accounts must not submit assistance through service methods.');
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }
    }

    public function test_normal_user_keeps_member_permissions_and_member_navigation(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $project = Project::factory()->withStatus('active')->create([
            'start_date' => today()->subDay(),
            'end_date' => today()->addMonth(),
            'application_start_date' => today()->subDay(),
            'application_deadline' => today()->addDay(),
        ]);
        $userRole = Role::query()->where('name', 'user')->firstOrFail();
        $user = User::factory()->create();
        $user->assignRole($userRole);

        $this->assertTrue($user->can('donate'));
        $this->assertTrue($user->can('view own donations'));
        $this->assertTrue($user->can('submit assistance applications'));

        $this->actingAs($user)
            ->get(route('donations.create', $project))
            ->assertOk();
        $this->actingAs($user)
            ->get(route('donations.mine'))
            ->assertOk();
        $this->actingAs($user)
            ->get(route('financial-assistance-applications.create', $project))
            ->assertForbidden();
    }

    public function test_super_admin_has_view_donation_and_disbursement_permissions(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $superAdmin = Role::query()->where('name', 'super-admin')->firstOrFail();

        $this->assertTrue($superAdmin->hasPermissionTo('view donations'));
        $this->assertTrue($superAdmin->hasPermissionTo('manage disbursements'));
        $this->assertDatabaseMissing('permissions', [
            'name' => 'manage donations',
            'guard_name' => 'web',
        ]);
    }

    public function test_historical_migration_removes_donation_access_from_assistance_admin_only(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $viewDonations = Permission::query()
            ->where('name', 'view donations')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $assistanceAdmin = Role::query()->where('name', 'assistant-admin')->firstOrFail();
        $assistanceAdmin->update(['name' => 'assistance-admin']);
        $roleId = (int) $assistanceAdmin->getKey();
        $user = User::factory()->create();
        $user->assignRole($assistanceAdmin);
        $assistanceAdmin->givePermissionTo($viewDonations);
        $assistanceAdmin->givePermissionTo(
            Permission::query()->where('name', 'view donation reports')->firstOrFail()
        );
        $assistanceAdmin->givePermissionTo(
            Permission::query()->where('name', 'manage own profile')->firstOrFail()
        );

        $migration = require database_path(
            'migrations/2026_12_22_094200_remove_donation_access_from_assistance_admin.php'
        );
        $migration->up();

        $this->assertSame($roleId, (int) $assistanceAdmin->fresh()->getKey());
        $this->assertFalse($assistanceAdmin->fresh()->hasPermissionTo('view donations'));
        $this->assertTrue($assistanceAdmin->fresh()->hasPermissionTo('view donation reports'));
        $this->assertTrue($assistanceAdmin->fresh()->hasPermissionTo('manage own profile'));
        $this->assertSame([$roleId], $user->fresh()->roles->modelKeys());
        $this->assertTrue(
            Role::query()->where('name', 'fund-manager')->firstOrFail()
                ->hasPermissionTo('view donations')
        );
        $this->assertTrue(
            Role::query()->where('name', 'super-admin')->firstOrFail()
                ->hasPermissionTo('view donations')
        );

    }

    public function test_forward_migration_removes_only_assistant_admin_donation_access(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $assistantAdmin = Role::query()->where('name', 'assistant-admin')->firstOrFail();
        $roleId = (int) $assistantAdmin->getKey();
        $user = User::factory()->create();
        $user->assignRole($assistantAdmin);

        $viewDonations = Permission::query()->where('name', 'view donations')->firstOrFail();
        $donationReports = Permission::query()->where('name', 'view donation reports')->firstOrFail();
        $manageOwnProfile = Permission::query()->where('name', 'manage own profile')->firstOrFail();
        $assistantAdmin->givePermissionTo($viewDonations, $donationReports, $manageOwnProfile);
        $otherPermissionIds = DB::table('role_has_permissions')
            ->where('role_id', $roleId)
            ->where('permission_id', '<>', $viewDonations->getKey())
            ->orderBy('permission_id')
            ->pluck('permission_id')
            ->all();

        $migration = require database_path(
            'migrations/2026_12_22_104000_remove_donation_access_from_assistant_admin.php'
        );
        $migration->up();
        $migration->up();

        $assistantAdmin = $assistantAdmin->fresh();
        $this->assertSame($roleId, (int) $assistantAdmin->getKey());
        $this->assertFalse($assistantAdmin->hasPermissionTo('view donations'));
        $this->assertTrue($assistantAdmin->hasPermissionTo('view donation reports'));
        $this->assertTrue($assistantAdmin->hasPermissionTo('manage own profile'));
        $this->assertSame([$roleId], $user->fresh()->roles->modelKeys());
        $this->assertSame(
            $otherPermissionIds,
            DB::table('role_has_permissions')
                ->where('role_id', $roleId)
                ->orderBy('permission_id')
                ->pluck('permission_id')
                ->all()
        );
        $this->assertTrue(
            Role::query()->where('name', 'fund-manager')->firstOrFail()
                ->hasPermissionTo('view donations')
        );
        $this->assertTrue(
            Role::query()->where('name', 'super-admin')->firstOrFail()
                ->hasPermissionTo('view donations')
        );
        $this->assertDatabaseHas('roles', [
            'id' => $roleId,
            'name' => 'assistant-admin',
            'guard_name' => 'web',
        ]);
    }

    public function test_forward_migration_grants_donation_view_to_assistant_admin_only(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $assistantAdmin = Role::query()->where('name', 'assistant-admin')->firstOrFail();
        $roleId = (int) $assistantAdmin->getKey();
        $viewDonations = Permission::query()->where('name', 'view donations')->firstOrFail();
        $donationReports = Permission::query()->where('name', 'view donation reports')->firstOrFail();
        $user = User::factory()->create();
        $user->assignRole($assistantAdmin);
        $assistantAdmin->givePermissionTo($donationReports);
        $assistantAdmin->revokePermissionTo($viewDonations);

        $migration = require database_path(
            'migrations/2026_12_22_105000_grant_donation_access_to_assistant_admin.php'
        );
        $migration->up();
        $migration->up();

        $assistantAdmin = $assistantAdmin->fresh();
        $this->assertSame($roleId, (int) $assistantAdmin->getKey());
        $this->assertTrue($assistantAdmin->hasPermissionTo('view donations'));
        $this->assertTrue($assistantAdmin->hasPermissionTo('view donation reports'));
        $this->assertSame([$roleId], $user->fresh()->roles->modelKeys());
        $this->assertTrue(
            Role::query()->where('name', 'fund-manager')->firstOrFail()
                ->hasPermissionTo('view donations')
        );
        $this->assertTrue(
            Role::query()->where('name', 'super-admin')->firstOrFail()
                ->hasPermissionTo('view donations')
        );
    }

    public function test_fund_manager_has_only_the_agreed_financial_permissions(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $fundManager = Role::query()->where('name', 'fund-manager')->firstOrFail();

        foreach ([
            'view categories',
            'view projects',
            'view donations',
            'view payments',
            'verify payments',
            'view funds',
            'manage disbursements',
        ] as $permission) {
            $this->assertTrue($fundManager->hasPermissionTo($permission));
        }

        foreach ([
            'review assistance applications',
            'manage funds',
            'view disbursements',
            'view fund transactions',
            'manage fund transactions',
        ] as $permission) {
            $this->assertFalse($fundManager->hasPermissionTo($permission));
        }
        $this->assertTrue($fundManager->hasPermissionTo('view assistance applications'));
    }

    public function test_assistance_admin_keeps_application_review_without_unrelated_financial_access(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $assistanceAdmin = Role::query()->where('name', 'assistant-admin')->firstOrFail();

        foreach ([
            'manage master data',
            'view categories',
            'manage categories',
            'view projects',
            'manage projects',
            'view assistance applications',
            'review assistance applications',
            'view assistance reports',
            'view project reports',
        ] as $permission) {
            $this->assertTrue($assistanceAdmin->hasPermissionTo($permission));
        }

        foreach ([
            'view payments',
            'verify payments',
            'view funds',
            'view financial reports',
            'view donation reports',
            'manage disbursements',
        ] as $permission) {
            $this->assertFalse($assistanceAdmin->hasPermissionTo($permission));
        }
        $this->assertTrue($assistanceAdmin->hasPermissionTo('view donations'));

        $user = User::factory()->create();
        $user->assignRole($assistanceAdmin);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'assistant-admin']))
            ->assertOk()
            ->assertDontSee('Total Income')
            ->assertDontSee('Fund Balance')
            ->assertSee('Donations')
            ->assertDontSee('My Donations')
            ->assertDontSee('My Aid');

        $this->get(route('role.categories.index', ['roleSlug' => 'assistant-admin']))
            ->assertOk()
            ->assertDontSee('Total Allocated Funds');

        $this->get(route('role.projects.index', ['roleSlug' => 'assistant-admin']))
            ->assertOk()
            ->assertDontSee('Total Assistance Disbursed');

        $this->get(route('role.donations.index', ['roleSlug' => 'assistant-admin']))
            ->assertOk();

        $this->assertTrue($user->can('review assistance applications'));
        $this->assertTrue($user->can(
            'reviewAny',
            FinancialAssistanceApplication::class
        ));
        $this->get(route('role.financial-assistance-applications.review', ['roleSlug' => 'assistant-admin']))
            ->assertOk();

        $this->get(route('role.reports.assistance', ['roleSlug' => 'assistant-admin']))
            ->assertOk()
            ->assertSee('Financial Assistance Report')
            ->assertDontSee('Financial Report');

        $this->get(route('role.reports.financial', ['roleSlug' => 'assistant-admin']))
            ->assertForbidden();
    }

    public function test_fund_manager_and_super_admin_can_mark_assistance_as_paid_but_assistance_admin_and_user_cannot(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $assistanceStatusCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $approvedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $assistanceStatusCategory->getKey(),
            'key' => 'approved',
            'value' => 'Approved',
            'label' => 'Approved',
            'is_active' => true,
        ]);

        $project = Project::factory()->withStatus('active')->create();
        $makeApplication = function () use ($project, $approvedStatus): FinancialAssistanceApplication {
            $application = FinancialAssistanceApplication::query()->create([
                'project_id' => $project->getKey(),
                'user_id' => User::factory()->create()->getKey(),
                'status_id' => $approvedStatus->getKey(),
                'requested_amount' => '500.00',
                'approved_amount' => '500.00',
                'contact_phone' => '+1 555 0100',
                'home_address' => '1 Example Road',
                'family_member_count' => 2,
                'reason' => 'Emergency support.',
            ]);
            $application->disbursement()->create(['payment_method' => 'collection']);

            return $application;
        };

        $approvedApplication = $makeApplication();

        $fundManager = User::factory()->create();
        $fundManager->assignRole(Role::query()->where('name', 'fund-manager')->firstOrFail());

        $this->actingAs($fundManager)
            ->patch(route('role.financial-assistance-applications.mark-paid', [
                'roleSlug' => 'fund-manager',
                'application' => $approvedApplication,
            ]))
            ->assertRedirect();

        $this->assertNotNull($approvedApplication->fresh()->disbursement?->disbursed_at);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::query()->where('name', 'super-admin')->firstOrFail());

        $secondApplication = $makeApplication();

        $this->actingAs($superAdmin)
            ->patch(route('role.financial-assistance-applications.mark-paid', [
                'roleSlug' => 'super-admin',
                'application' => $secondApplication,
            ]))
            ->assertRedirect();

        $this->assertNotNull($secondApplication->fresh()->disbursement?->disbursed_at);

        foreach (['assistant-admin', 'user'] as $roleName) {
            $unauthorized = User::factory()->create();
            $unauthorized->assignRole(Role::query()->where('name', $roleName)->firstOrFail());
            $thirdApplication = $makeApplication();

            $this->actingAs($unauthorized)
                ->patch(route('role.financial-assistance-applications.mark-paid', [
                    'roleSlug' => $roleName,
                    'application' => $thirdApplication,
                ]))
                ->assertForbidden();
        }
    }

    public function test_fund_manager_cannot_approve_reject_or_disburse_ineligible_applications(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $statuses = collect(['pending', 'approved', 'rejected'])->mapWithKeys(
            fn (string $key): array => [$key => MasterDataItem::query()->create([
                'master_data_category_id' => $statusCategory->getKey(),
                'key' => $key,
                'value' => str($key)->headline()->toString(),
                'label' => str($key)->headline()->toString(),
                'is_active' => true,
            ])]
        );
        $project = Project::factory()->withStatus('active')->create();
        $makeApplication = function (MasterDataItem $status) use ($project): FinancialAssistanceApplication {
            $application = FinancialAssistanceApplication::query()->create([
                'project_id' => $project->getKey(),
                'user_id' => User::factory()->create()->getKey(),
                'status_id' => $status->getKey(),
                'requested_amount' => '500.00',
                'approved_amount' => $status->key === 'approved' ? '500.00' : null,
                'contact_phone' => '+1 555 0100',
                'home_address' => '1 Example Road',
                'family_member_count' => 2,
                'reason' => 'Emergency support.',
            ]);
            $application->disbursement()->create(['payment_method' => 'collection']);

            return $application;
        };

        $fundManager = User::factory()->create();
        $fundManager->assignRole(Role::query()->where('name', 'fund-manager')->firstOrFail());

        $pending = $makeApplication($statuses['pending']);
        $rejected = $makeApplication($statuses['rejected']);
        $approved = $makeApplication($statuses['approved']);

        $this->actingAs($fundManager)
            ->patch(route('role.financial-assistance-applications.approve', [
                'roleSlug' => 'fund-manager',
                'application' => $pending,
            ]), ['approved_amount' => '500.00'])
            ->assertForbidden();

        $this->actingAs($fundManager)
            ->patch(route('role.financial-assistance-applications.reject', [
                'roleSlug' => 'fund-manager',
                'application' => $pending,
            ]), ['review_note' => 'Not eligible for review.'])
            ->assertForbidden();

        $service = app(FinancialAssistanceApplicationService::class);
        foreach ([
            fn () => $service->approve($pending->getKey(), $fundManager, null, 500.00),
            fn () => $service->reject($pending->getKey(), $fundManager, 'Not eligible for review.'),
        ] as $reviewAttempt) {
            try {
                $reviewAttempt();
                $this->fail('Fund Managers must not review assistance applications through the service.');
            } catch (AuthorizationException) {
                $this->assertSame($statuses['pending']->getKey(), $pending->fresh()->status_id);
            }
        }

        foreach ([$pending, $rejected] as $ineligible) {
            $this->actingAs($fundManager)
                ->patch(route('role.financial-assistance-applications.mark-paid', [
                    'roleSlug' => 'fund-manager',
                    'application' => $ineligible,
                ]))
                ->assertSessionHasErrors('payment');
            $this->assertNull($ineligible->fresh()->disbursement?->disbursed_at);
        }

        $this->actingAs($fundManager)
            ->patch(route('role.financial-assistance-applications.mark-paid', [
                'roleSlug' => 'fund-manager',
                'application' => $approved,
            ]))
            ->assertRedirect();
        $this->assertNotNull($approved->fresh()->disbursement?->disbursed_at);

        $this->actingAs($fundManager)
            ->patch(route('role.financial-assistance-applications.mark-paid', [
                'roleSlug' => 'fund-manager',
                'application' => $approved,
            ]))
            ->assertSessionHasErrors('payment');
    }

    public function test_fund_manager_disbursement_list_contains_only_approved_eligible_records(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $statuses = collect(['pending', 'approved', 'rejected'])->mapWithKeys(
            fn (string $key): array => [$key => MasterDataItem::query()->create([
                'master_data_category_id' => $statusCategory->getKey(),
                'key' => $key,
                'value' => str($key)->headline()->toString(),
                'label' => str($key)->headline()->toString(),
                'is_active' => true,
            ])]
        );
        $project = Project::factory()->withStatus('active')->create();
        $createApplication = function (MasterDataItem $status, string $reason, string $phone, array $extra = []) use ($project): FinancialAssistanceApplication {
            $disbursedAt = $extra['disbursed_at'] ?? null;
            unset($extra['disbursed_at']);
            $application = FinancialAssistanceApplication::query()->create([
                'project_id' => $project->getKey(),
                'user_id' => User::factory()->create()->getKey(),
                'status_id' => $status->getKey(),
                'requested_amount' => '500.00',
                'approved_amount' => $status->key === 'approved' ? '500.00' : null,
                'contact_phone' => $phone,
                'home_address' => '1 Example Road',
                'family_member_count' => 2,
                'reason' => $reason,
                ...$extra,
            ]);
            $application->disbursement()->create([
                'payment_method' => 'collection',
                'disbursed_at' => $disbursedAt,
            ]);

            return $application;
        };

        $pending = $createApplication($statuses['pending'], 'Pending private reason.', 'PENDING-PRIVATE-PHONE');
        $rejected = $createApplication($statuses['rejected'], 'Rejected private reason.', 'REJECTED-PRIVATE-PHONE');
        $approved = $createApplication($statuses['approved'], 'Approved private reason.', 'APPROVED-PAYOUT-PHONE');
        $paid = $createApplication($statuses['approved'], 'Paid private reason.', 'PAID-PAYOUT-PHONE', [
            'disbursed_at' => now(),
        ]);

        $fundManager = User::factory()->create();
        $fundManager->assignRole(Role::query()->where('name', 'fund-manager')->firstOrFail());

        $this->actingAs($fundManager)
            ->get(route('role.financial-assistance-applications.disbursements.index', [
                'roleSlug' => 'fund-manager',
                'status' => 'all',
            ]))
            ->assertOk()
            ->assertSee('APPROVED-PAYOUT-PHONE')
            ->assertSee('PAID-PAYOUT-PHONE')
            ->assertDontSee('PENDING-PRIVATE-PHONE')
            ->assertDontSee('REJECTED-PRIVATE-PHONE')
            ->assertDontSee('Pending private reason.')
            ->assertDontSee('Rejected private reason.');

        $this->get(route('role.financial-assistance-applications.disbursements.index', [
            'roleSlug' => 'fund-manager',
            'status' => 'awaiting',
        ]))
            ->assertOk()
            ->assertSee('APPROVED-PAYOUT-PHONE')
            ->assertDontSee('PAID-PAYOUT-PHONE');

        $this->get(route('role.financial-assistance-applications.disbursements.index', [
            'roleSlug' => 'fund-manager',
            'status' => 'paid',
        ]))
            ->assertOk()
            ->assertSee('PAID-PAYOUT-PHONE')
            ->assertDontSee('APPROVED-PAYOUT-PHONE');

        $this->get(route('role.financial-assistance-applications.review', [
            'roleSlug' => 'fund-manager',
        ]))
            ->assertOk()
            ->assertDontSee('Export CSV');

        foreach ([$pending, $rejected] as $ineligible) {
            $this->get(route('role.financial-assistance-applications.disbursements.show', [
                'roleSlug' => 'fund-manager',
                'id' => $ineligible->getKey(),
            ]))->assertNotFound();
            $this->get(route('role.financial-assistance-applications.show', [
                'roleSlug' => 'fund-manager',
                'id' => $ineligible->getKey(),
            ]))
                ->assertOk()
                ->assertDontSee('Review decision')
                ->assertDontSee('Approve application')
                ->assertDontSee('Reject application');
        }

        $this->get(route('role.financial-assistance-applications.disbursements.show', [
            'roleSlug' => 'fund-manager',
            'id' => $paid->getKey(),
        ]))->assertOk()->assertSee('PAID-PAYOUT-PHONE');
        $this->get(route('role.financial-assistance-applications.documents.download', [
            'roleSlug' => 'fund-manager',
            'application' => $pending,
            'document' => 999999,
        ]))->assertNotFound();
    }

    public function test_view_assistance_permission_allows_reading_applications_in_any_status_category(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $unrelatedCategory = MasterDataCategory::query()->create([
            'key' => 'unrelated-status',
            'name' => 'Unrelated Status',
            'is_active' => true,
        ]);
        $approvedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $unrelatedCategory->getKey(),
            'key' => 'approved',
            'value' => 'Approved',
            'label' => 'Approved',
            'is_active' => true,
        ]);
        $project = Project::factory()->withStatus('active')->create();
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $approvedStatus->getKey(),
            'requested_amount' => '500.00',
            'approved_amount' => '500.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '1 Example Road',
            'family_member_count' => 2,
            'reason' => 'Private application details.',
        ]);
        $fundManager = User::factory()->create();
        $fundManager->assignRole(Role::query()->where('name', 'fund-manager')->firstOrFail());

        $this->actingAs($fundManager)
            ->get(route('role.financial-assistance-applications.review.show', [
                'roleSlug' => 'fund-manager',
                'id' => $application->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Private application details.')
            ->assertDontSee('Review decision');
    }

    public function test_payout_panel_is_shown_once_only_on_fund_manager_disbursement_details(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $statuses = collect(['pending', 'approved'])->mapWithKeys(
            fn (string $key): array => [$key => MasterDataItem::query()->create([
                'master_data_category_id' => $statusCategory->getKey(),
                'key' => $key,
                'value' => str($key)->headline()->toString(),
                'label' => str($key)->headline()->toString(),
                'is_active' => true,
            ])]
        );
        $project = Project::factory()->withStatus('active')->create();
        $createApplication = function (MasterDataItem $status) use ($project): FinancialAssistanceApplication {
            $application = FinancialAssistanceApplication::query()->create([
                'project_id' => $project->getKey(),
                'user_id' => User::factory()->create()->getKey(),
                'status_id' => $status->getKey(),
                'requested_amount' => '500.00',
                'approved_amount' => $status->key === 'approved' ? '500.00' : null,
                'contact_phone' => '+1 555 0100',
                'home_address' => '1 Example Road',
                'family_member_count' => 2,
                'reason' => 'Emergency support.',
            ]);
            $application->disbursement()->create(['payment_method' => 'collection']);

            return $application;
        };
        $approvedApplication = $createApplication($statuses['approved']);
        $pendingApplication = $createApplication($statuses['pending']);
        $fundManager = User::factory()->create();
        $fundManager->assignRole(Role::query()->where('name', 'fund-manager')->firstOrFail());
        $assistanceAdmin = User::factory()->create();
        $assistanceAdmin->assignRole(Role::query()->where('name', 'assistant-admin')->firstOrFail());

        $fundManagerResponse = $this->actingAs($fundManager)
            ->get(route('role.financial-assistance-applications.disbursements.show', [
                'roleSlug' => 'fund-manager',
                'id' => $approvedApplication->getKey(),
            ]))
            ->assertOk()
            ->assertDontSee('Review decision');
        $this->assertSame(1, substr_count($fundManagerResponse->getContent(), 'Payment and receipt'));

        $this->get(route('role.financial-assistance-applications.review.show', [
            'roleSlug' => 'fund-manager',
            'id' => $approvedApplication->getKey(),
        ]))
            ->assertOk()
            ->assertDontSee('Review decision')
            ->assertDontSee('Approve application')
            ->assertDontSee('Reject application');

        $assistanceAdminResponse = $this->actingAs($assistanceAdmin)
            ->get(route('role.financial-assistance-applications.review.show', [
                'roleSlug' => 'assistant-admin',
                'id' => $pendingApplication->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Review decision');
        $this->assertSame(0, substr_count($assistanceAdminResponse->getContent(), 'Payment and receipt'));

        $this->get(route('role.financial-assistance-applications.disbursements.show', [
            'roleSlug' => 'assistant-admin',
            'id' => $approvedApplication->getKey(),
        ]))->assertForbidden();
    }

    public function test_approved_application_without_a_valid_amount_is_visible_but_cannot_be_paid(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $approvedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $statusCategory->getKey(),
            'key' => 'approved',
            'value' => 'Approved',
            'label' => 'Approved',
            'is_active' => true,
        ]);
        $project = Project::factory()->withStatus('active')->create();
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $approvedStatus->getKey(),
            'requested_amount' => '500.00',
            'approved_amount' => null,
            'contact_phone' => '+1 555 0100',
            'home_address' => '1 Example Road',
            'family_member_count' => 2,
            'reason' => 'Emergency support.',
        ]);
        $application->disbursement()->create(['payment_method' => 'collection']);
        $fundManager = User::factory()->create();
        $fundManager->assignRole(Role::query()->where('name', 'fund-manager')->firstOrFail());

        $this->actingAs($fundManager)
            ->get(route('role.financial-assistance-applications.disbursements.index', [
                'roleSlug' => 'fund-manager',
            ]))
            ->assertOk()
            ->assertSee('Amount not recorded')
            ->assertSee('Payout blocked')
            ->assertSee('Review record');

        $this->get(route('role.financial-assistance-applications.disbursements.show', [
            'roleSlug' => 'fund-manager',
            'id' => $application->getKey(),
        ]))
            ->assertOk()
            ->assertSee('The approved amount is missing.')
            ->assertDontSee('Mark as paid');

        try {
            app(AssistanceDisbursementService::class)->markPaid($application, $fundManager);
            $this->fail('An application without a recorded approved amount must not be marked as paid.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment', $exception->errors());
        }

        $this->assertNull($application->fresh()->disbursement?->disbursed_at);
    }

    public function test_assistance_admin_cannot_disburse_and_fund_manager_service_call_requires_permission(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $approvedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $statusCategory->getKey(),
            'key' => 'approved',
            'value' => 'Approved',
            'label' => 'Approved',
            'is_active' => true,
        ]);
        $project = Project::factory()->withStatus('active')->create();
        $application = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $approvedStatus->getKey(),
            'requested_amount' => '500.00',
            'approved_amount' => '500.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '1 Example Road',
            'family_member_count' => 2,
            'reason' => 'Emergency support.',
        ]);
        $application->disbursement()->create(['payment_method' => 'collection']);

        $assistanceAdmin = User::factory()->create();
        $assistanceAdmin->assignRole(Role::query()->where('name', 'assistant-admin')->firstOrFail());
        $this->assertFalse($assistanceAdmin->can('manage disbursements'));

        try {
            app(AssistanceDisbursementService::class)->markPaid(
                $application,
                $assistanceAdmin
            );
            $this->fail('Assistance Admin must not call markPaid.');
        } catch (AuthorizationException) {
            $this->assertNull($application->fresh()->disbursement?->disbursed_at);
        }
    }

    public function test_view_funds_alone_does_not_allow_disbursement(): void
    {
        $viewFunds = Permission::query()->firstOrCreate([
            'name' => 'view funds',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->create([
            'name' => 'fund-viewer',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($viewFunds);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->assertTrue($user->can('view funds'));
        $this->assertFalse($user->can('manage disbursements'));
    }

    public function test_fund_manager_can_access_dashboard_and_cannot_review_assistance(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $role = Role::query()->where('name', 'fund-manager')->firstOrFail();
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('Quick Overview')
            ->assertSee('Fund Overview')
            ->assertDontSee('Total Received')
            ->assertDontSee('Reserved Funds')
            ->assertDontSee('Available Balance')
            ->assertDontSee('My Donations')
            ->assertDontSee('My Aid');

        $application = new FinancialAssistanceApplication;
        $this->assertFalse($user->can('review', $application));
        $this->actingAs($user)
            ->get(route('role.financial-assistance-applications.review', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertDontSee('Export CSV');
    }

    public function test_view_payments_permission_is_required_for_payment_lists(): void
    {
        $role = Role::query()->create(['name' => 'payment-user', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::query()->create([
            'name' => 'manage donations',
            'guard_name' => 'web',
        ]));
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.donations.index', ['roleSlug' => 'payment-user']))
            ->assertForbidden();
    }

    public function test_verify_payments_permission_is_required_for_payment_actions(): void
    {
        $role = Role::query()->create(['name' => 'payment-viewer', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::query()->create([
            'name' => 'view payments',
            'guard_name' => 'web',
        ]));
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.donations.payments.verification', ['roleSlug' => 'payment-viewer']))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('role.donations.payments.review', [
                'roleSlug' => 'payment-viewer',
                'payment' => 1,
            ]))
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('role.donations.payments.verify', [
                'roleSlug' => 'payment-viewer',
                'payment' => 1,
            ]))
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('role.donations.payments.reject', [
                'roleSlug' => 'payment-viewer',
                'payment' => 1,
            ]), ['review_note' => 'This payment proof is invalid.'])
            ->assertForbidden();
    }

    public function test_assistance_admin_review_details_do_not_expose_payout_controls_or_payment_details(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $approvedStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $statusCategory->getKey(),
            'key' => 'approved',
            'value' => 'Approved',
            'label' => 'Approved',
            'is_active' => true,
        ]);
        $currencyCategory = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'currency'],
            ['name' => 'Currency', 'is_active' => true]
        );
        MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $currencyCategory->getKey(), 'key' => 'mmk'],
            ['value' => 'MMK', 'label' => 'Myanmar Kyat', 'is_active' => true]
        );

        $project = Project::factory()->create();
        $paidApplication = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $approvedStatus->getKey(),
            'requested_amount' => '700.00',
            'approved_amount' => '500.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '1 Example Road',
            'family_member_count' => 2,
            'reason' => 'Emergency support.',
        ]);
        $paidApplication->disbursement()->create([
            'payment_method' => 'transfer',
            'payment_provider' => 'Private provider',
            'payment_account_holder' => 'Private account holder',
            'payment_account_number' => 'PRIVATE-ACCOUNT-NUMBER',
            'disbursed_at' => '2026-05-04 14:30:00',
        ]);
        $unpaidApplication = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'status_id' => $approvedStatus->getKey(),
            'requested_amount' => '700.00',
            'approved_amount' => '500.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '1 Example Road',
            'family_member_count' => 2,
            'reason' => 'Emergency support.',
        ]);
        $assistanceAdmin = User::factory()->create();
        $assistanceAdmin->assignRole(Role::query()->where('name', 'assistant-admin')->firstOrFail());

        $this->actingAs($assistanceAdmin)
            ->get(route('role.financial-assistance-applications.show', [
                'roleSlug' => 'assistant-admin',
                'id' => $paidApplication->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Applicant details')
            ->assertSee('Approved amount')
            ->assertDontSee('Payment and receipt')
            ->assertDontSee('Disbursement status')
            ->assertDontSee('PRIVATE-ACCOUNT-NUMBER')
            ->assertDontSee('Private account holder');

        $this->get(route('role.financial-assistance-applications.show', [
            'roleSlug' => 'assistant-admin',
            'id' => $unpaidApplication->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Applicant details')
            ->assertDontSee('Payment and receipt')
            ->assertDontSee('Awaiting payment');

        $this->get(route('role.donations.index', ['roleSlug' => 'assistant-admin']))
            ->assertOk();
        $this->get(route('role.donations.show', [
            'roleSlug' => 'assistant-admin',
            'id' => 1,
        ]))->assertNotFound();
        $this->patch(route('role.donations.payments.verify', [
            'roleSlug' => 'assistant-admin',
            'payment' => 1,
        ]))->assertForbidden();
        $this->patch(route('role.donations.payments.reject', [
            'roleSlug' => 'assistant-admin',
            'payment' => 1,
        ]), ['review_note' => 'Not authorized.'])->assertForbidden();

        try {
            app(Donations::class)->verifyPayment(1, $assistanceAdmin);
            $this->fail('Assistance Admin must not verify donation payments.');
        } catch (AuthorizationException $exception) {
            $this->assertSame('This action is unauthorized.', $exception->getMessage());
        }

        try {
            app(Donations::class)->rejectPayment(1, $assistanceAdmin, 'Not authorized.');
            $this->fail('Assistance Admin must not reject donation payments.');
        } catch (AuthorizationException $exception) {
            $this->assertSame('This action is unauthorized.', $exception->getMessage());
        }

        $this->assertTrue($assistanceAdmin->can('review assistance applications'));
        $this->assertTrue($assistanceAdmin->can('view donations'));
        $this->assertFalse($assistanceAdmin->can('view payments'));
        $this->assertFalse($assistanceAdmin->can('verify payments'));
        $this->assertFalse($assistanceAdmin->can('manage disbursements'));
    }
}
