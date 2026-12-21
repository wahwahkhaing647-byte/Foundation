<?php

namespace Tests\Feature\Auth;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\RegistrationService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register')
            ->assertStatus(200)
            ->assertSee('Show password')
            ->assertSee('Show confirmation password')
            ->assertSee('x-bind:type="showPassword ? \'text\' : \'password\'"', false)
            ->assertSee('x-bind:type="showConfirmation ? \'text\' : \'password\'"', false)
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-controls="password_confirmation"', false);
    }

    public function test_registration_otp_screen_shows_six_digit_inputs(): void
    {
        $response = $this->withSession([
            'pending_registration_email' => 'test@example.com',
        ])->get(route('register.otp'));

        $response->assertOk()
            ->assertSee('Check your inbox')
            ->assertSee('test@example.com')
            ->assertSee('name="otp"', false);

        $this->assertSame(
            6,
            substr_count($response->getContent(), 'aria-label="Verification code digit ')
        );
    }

    public function test_registration_form_does_not_offer_role_selection(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertDontSee('name="role"', false)
            ->assertDontSee('Choose Your Account Type');
    }

    public function test_verified_web_registration_assigns_only_the_default_role(): void
    {
        $defaultRole = Role::query()->create([
            'name' => config('foundation.roles.default'),
            'guard_name' => 'web',
        ]);
        Redis::shouldReceive('get')
            ->once()
            ->with('register:web:member@example.test')
            ->andReturn(json_encode([
                'name' => 'New Member',
                'email' => 'member@example.test',
                'password' => Hash::make('password'),
                'otp_hash' => Hash::make('123456'),
            ]));
        Redis::shouldReceive('incr')
            ->once()
            ->with('register:web:attempts:member@example.test')
            ->andReturn(1);
        Redis::shouldReceive('expire')
            ->once()
            ->with('register:web:attempts:member@example.test', 3600);
        Redis::shouldReceive('del')
            ->twice()
            ->withArgs(fn (string $key): bool => in_array($key, [
                'register:web:member@example.test',
                'register:web:attempts:member@example.test',
            ], true));

        $user = app(RegistrationService::class)
            ->verifyWebCode('member@example.test', '123456');

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole($defaultRole));
        $this->assertCount(1, $user->roles);
        $roleChange = ActivityLog::query()
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->getKey())
            ->where('action', 'Role Assigned')
            ->firstOrFail();

        $this->assertNull($roleChange->user_id);
        $this->assertSame(ActivityLog::ROLE_CHANGE_INITIAL_ASSIGNMENT, $roleChange->properties['change_type']);
        $this->assertNull($roleChange->properties['old_role_id']);
        $this->assertNull($roleChange->properties['old_role_name']);
        $this->assertSame($defaultRole->getKey(), $roleChange->properties['new_role_id']);
        $this->assertSame($defaultRole->name, $roleChange->properties['new_role_name']);
    }

    public function test_initial_role_assignment_log_does_not_use_an_authenticated_actor(): void
    {
        $actor = User::factory()->create();
        $user = User::factory()->create();
        $role = Role::query()->create([
            'name' => 'user',
            'guard_name' => 'web',
        ]);

        app(ActivityLogService::class)->recordRoleChange(
            $user,
            null,
            $role,
            ActivityLog::ROLE_CHANGE_INITIAL_ASSIGNMENT,
            actor: $actor
        );

        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->getKey(),
            'action' => 'Role Assigned',
            'user_id' => null,
        ]);
    }

    public function test_new_users_can_register(): void
    {
        $defaultRole = Role::query()->create([
            'name' => config('foundation.roles.default'),
            'guard_name' => 'web',
        ]);
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
        $this->assertTrue(User::first()->hasRole($defaultRole));
        Notification::assertSentTo(User::first(), VerifyEmail::class);
    }

    public function test_public_registration_cannot_assign_roles_or_permissions(): void
    {
        $defaultRole = Role::query()->create([
            'name' => config('foundation.roles.default'),
            'guard_name' => 'web',
        ]);
        Notification::fake();

        $this->post('/register', [
            'name' => 'New Member',
            'email' => 'member@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'super-admin',
            'roles' => ['super-admin'],
            'permissions' => ['manage users', 'manage roles', 'manage permissions'],
        ])->assertRedirect(route('home', absolute: false));

        $user = User::query()->where('email', 'member@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole($defaultRole));
        $this->assertTrue($user->getAllPermissions()->isEmpty());
    }
}
