<?php

namespace Tests\Feature;

use App\Models\FinancialAssistanceApplication;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\FoundationRbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationReviewPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_manage_donations(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $superAdmin = Role::query()->where('name', 'super-admin')->firstOrFail();

        $this->assertTrue($superAdmin->hasPermissionTo('manage donations'));
    }

    public function test_fund_manager_has_only_the_agreed_financial_permissions(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $fundManager = Role::query()->where('name', 'fund-manager')->firstOrFail();

        foreach ([
            'view categories',
            'view projects',
            'view donations',
            'manage donations',
            'view payments',
            'verify payments',
            'view funds',
        ] as $permission) {
            $this->assertTrue($fundManager->hasPermissionTo($permission));
        }

        foreach ([
            'review assistance applications',
            'view assistance applications',
            'manage funds',
            'view disbursements',
            'manage disbursements',
            'view fund transactions',
            'manage fund transactions',
        ] as $permission) {
            $this->assertFalse($fundManager->hasPermissionTo($permission));
        }
    }

    public function test_assistance_admin_keeps_existing_permissions_and_gets_fund_manager_access(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        $assistanceAdmin = Role::query()->where('name', 'assistance-admin')->firstOrFail();

        foreach ([
            'manage master data',
            'view categories',
            'manage categories',
            'view projects',
            'manage projects',
            'view assistance applications',
            'review assistance applications',
            'view donations',
            'manage donations',
            'view payments',
            'verify payments',
            'view funds',
        ] as $permission) {
            $this->assertTrue($assistanceAdmin->hasPermissionTo($permission));
        }

        $user = User::factory()->create();
        $user->assignRole($assistanceAdmin);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'assistance-admin']))
            ->assertOk()
            ->assertSee('Total Income')
            ->assertSee('Assistance Paid')
            ->assertSee('Fund Balance')
            ->assertSee('Reserved Amount')
            ->assertSee('Available for Approvals');

        $this->get(route('role.donations.index', ['roleSlug' => 'assistance-admin']))
            ->assertOk();

        $this->get(route('role.financial-assistance-applications.review', ['roleSlug' => 'assistance-admin']))
            ->assertOk();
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
            ->assertSee('Total Income')
            ->assertSee('Assistance Paid')
            ->assertSee('Fund Balance')
            ->assertSee('Reserved Amount')
            ->assertSee('Available for Approvals');

        $application = new FinancialAssistanceApplication;
        $this->assertFalse($user->can('review', $application));
        $this->actingAs($user)
            ->get(route('role.financial-assistance-applications.review', ['roleSlug' => 'fund-manager']))
            ->assertForbidden();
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
}
