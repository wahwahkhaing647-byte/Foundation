<?php

namespace Tests\Feature;

use App\Http\Requests\DonationsRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\GeneralSupportSettings;
use Database\Seeders\FoundationRbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeneralSupportIncomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_fund_manager_can_view_income_and_existing_fund_overview(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $manager = $this->userWithRole('fund-manager');

        $this->actingAs($manager)
            ->get(route('role.general-support.income', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('General Support Fund')
            ->assertSee('Total General Support Income')
            ->assertSee('Available General Support Balance');

        $this->get(route('role.fund-overview', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('General Support Income')
            ->assertSee('Paid Operating Expenses')
            ->assertSee('General Support Balance');

        $this->get(route('role.general-support.income', [
            'roleSlug' => 'fund-manager',
            'from' => '2026-12-01',
            'to' => '2026-12-31',
            'per_page' => 20,
        ]))->assertOk()->assertSee('2026-12-01')->assertSee('2026-12-31');
    }

    public function test_donation_selection_minimum_tracks_the_current_admin_setting(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        app(GeneralSupportSettings::class)->updateAllocationPercentage(35);

        $request = new DonationsRequest;

        $this->assertContains('min:35', $request->rules()['general_support_percentage']);
    }

    public function test_assistance_admin_and_regular_user_cannot_view_internal_income(): void
    {
        $this->seed(FoundationRbacSeeder::class);

        foreach (['assistant-admin', 'user'] as $roleName) {
            $this->actingAs($this->userWithRole($roleName))
                ->get(route('role.general-support.income', ['roleSlug' => $roleName]))
                ->assertForbidden();
        }
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::query()->where('name', $roleName)->where('guard_name', 'web')->firstOrFail());

        return $user;
    }
}
