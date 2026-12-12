<?php

namespace Tests\Feature;

use App\Models\Role;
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
}
