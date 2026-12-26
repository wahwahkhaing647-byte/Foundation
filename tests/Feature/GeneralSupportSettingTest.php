<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\GeneralSupportSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeneralSupportSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_setting_returns_ten_percent(): void
    {
        $this->assertSame(10, app(GeneralSupportSettings::class)->allocationPercentage());
    }

    public function test_about_page_allocation_chart_uses_the_backend_default_and_setting(): void
    {
        $this->get(route('public.about'))
            ->assertOk()
            ->assertSee('Project Fund<br><strong>90%</strong>', false)
            ->assertSee('General Support<br><strong>10%</strong>', false)
            ->assertSee('conic-gradient(#13a574 0deg 324deg, #f59e0b 324deg 360deg)', false);

        app(GeneralSupportSettings::class)->updateAllocationPercentage(40);

        $this->get(route('public.about'))
            ->assertOk()
            ->assertSee('Project Fund<br><strong>60%</strong>', false)
            ->assertSee('General Support<br><strong>40%</strong>', false)
            ->assertSee('conic-gradient(#13a574 0deg 216deg, #f59e0b 216deg 360deg)', false);
    }

    public function test_super_admin_can_view_and_update_supported_percentage_values(): void
    {
        $admin = $this->userWithRole('super-admin', superAdmin: true);
        $url = route('role.settings.general-support.edit', ['roleSlug' => 'super-admin']);

        $this->actingAs($admin)->get($url)->assertOk()->assertSee('10');
        $this->actingAs($admin)->put(route('role.settings.general-support.update', ['roleSlug' => 'super-admin']), [
            'allocation_percentage' => '10',
        ])->assertRedirect($url)->assertSessionHas('status');
        $this->assertSame(10, app(GeneralSupportSettings::class)->allocationPercentage());

        $this->actingAs($admin)->put(route('role.settings.general-support.update', ['roleSlug' => 'super-admin']), [
            'allocation_percentage' => '100',
        ])->assertRedirect($url);
        $this->assertSame(100, app(GeneralSupportSettings::class)->allocationPercentage());
    }

    public function test_invalid_setting_values_are_rejected(): void
    {
        $admin = $this->userWithRole('super-admin', superAdmin: true);
        $url = route('role.settings.general-support.update', ['roleSlug' => 'super-admin']);

        foreach ([9, 101, '10.5', 'not-a-number'] as $percentage) {
            $this->actingAs($admin)->from(route('role.settings.general-support.edit', ['roleSlug' => 'super-admin']))
                ->put($url, ['allocation_percentage' => $percentage])
                ->assertSessionHasErrors('allocation_percentage');
        }

        $this->assertSame(10, app(GeneralSupportSettings::class)->allocationPercentage());
    }

    public function test_only_super_admin_can_view_or_update_setting(): void
    {
        foreach (['fund-manager', 'assistant-admin', 'user'] as $roleName) {
            $user = $this->userWithRole($roleName);
            $this->actingAs($user)
                ->get(route('role.settings.general-support.edit', ['roleSlug' => $roleName]))
                ->assertForbidden();
            $this->actingAs($user)
                ->put(route('role.settings.general-support.update', ['roleSlug' => $roleName]), [
                    'allocation_percentage' => 50,
                ])
                ->assertForbidden();
        }

        $this->assertSame(10, app(GeneralSupportSettings::class)->allocationPercentage());
    }

    public function test_updating_setting_does_not_change_existing_null_payment_snapshots(): void
    {
        $admin = $this->userWithRole('super-admin', superAdmin: true);
        $payment = $this->createHistoricalPayment();

        $this->actingAs($admin)->put(route('role.settings.general-support.update', ['roleSlug' => 'super-admin']), [
            'allocation_percentage' => 40,
        ])->assertRedirect();

        $this->assertNull($payment->fresh()->general_support_percentage);
        $this->assertNull($payment->fresh()->general_support_amount);
        $this->assertNull($payment->fresh()->project_fund_amount);
    }

    private function userWithRole(string $roleName, bool $superAdmin = false): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

        if ($superAdmin) {
            $permission = Permission::query()->firstOrCreate([
                'name' => 'manage system permissions',
                'guard_name' => 'web',
            ]);
            $role->givePermissionTo($permission);
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createHistoricalPayment(): DonationPayment
    {
        $projectStatus = $this->statusItem('project-status', 'active');
        $categoryStatus = $this->statusItem('category-status', 'active');
        $paymentStatus = $this->statusItem('payment-status', 'received');
        $owner = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Education',
            'description' => 'Education support.',
            'created_by' => $owner->getKey(),
            'status_id' => $categoryStatus->getKey(),
        ]);
        $project = Project::query()->create([
            'category_id' => $category->getKey(),
            'project_code' => 'GS-'.uniqid(),
            'name' => 'Education project',
            'description' => 'Project description.',
            'target_fund_amount' => '1000.00',
            'status_id' => $projectStatus->getKey(),
            'created_by' => $owner->getKey(),
        ]);
        $donation = Donation::query()->create([
            'user_id' => $owner->getKey(),
            'project_id' => $project->getKey(),
            'amount' => '1000.00',
            'status_id' => $paymentStatus->getKey(),
            'donated_at' => now(),
        ]);

        return DonationPayment::query()->create([
            'donation_id' => $donation->getKey(),
            'amount' => '1000.00',
            'method' => 'kpay',
            'status_id' => $paymentStatus->getKey(),
            'verified_at' => now(),
        ]);
    }

    private function statusItem(string $categoryKey, string $itemKey): MasterDataItem
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => $categoryKey],
            ['name' => $categoryKey, 'is_active' => true]
        );

        return MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $category->getKey(), 'key' => $itemKey],
            ['value' => ucfirst($itemKey), 'label' => ucfirst($itemKey), 'is_active' => true]
        );
    }
}
