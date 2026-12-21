<?php

namespace Tests\Feature\Auth;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class GitHubOAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->firstOrCreate([
            'name' => config('foundation.roles.default'),
            'guard_name' => 'web',
        ]);
    }

    public function test_github_redirects_to_the_authorization_provider(): void
    {
        $authorizationUrl = 'https://github.com/login/oauth/authorize?client_id=test-client';
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(redirect()->away($authorizationUrl));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('github')
            ->andReturn($provider);

        $this->get(route('github'))
            ->assertRedirect($authorizationUrl);
    }

    public function test_new_github_user_is_created_and_authenticated(): void
    {
        $this->mockGithubUser($this->socialiteUser([
            'id' => 'github-123',
            'name' => 'Octocat Example',
            'nickname' => 'octocat',
            'email' => 'octocat@example.test',
        ]));

        $response = $this->get(route('github.callback'));

        $user = User::query()->where('email', 'octocat@example.test')->firstOrFail();

        $this->assertDatabaseCount('users', 1);
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Octocat', $user->first_name);
        $this->assertSame('Example', $user->last_name);
        $response->assertRedirect(route('user.home', absolute: false))
            ->assertSessionHas('login_method', 'github')
            ->assertSessionHas('login_action', 'register');
    }

    public function test_new_github_user_is_marked_as_email_verified(): void
    {
        $this->mockGithubUser($this->socialiteUser([
            'id' => 'github-verified-email',
            'name' => 'Verified Email',
            'nickname' => 'verified-email',
            'email' => 'verified@example.test',
        ]));

        $this->get(route('github.callback'));

        $user = User::query()->where('email', 'verified@example.test')->firstOrFail();

        $this->assertNotNull($user->email_verified_at);
    }

    public function test_new_github_user_receives_the_configured_default_role(): void
    {
        $defaultRole = Role::query()->firstOrCreate([
            'name' => config('foundation.roles.default'),
            'guard_name' => 'web',
        ]);

        $this->mockGithubUser($this->socialiteUser([
            'id' => 'github-default-role',
            'name' => 'Default Role',
            'nickname' => 'default-role',
            'email' => 'default-role@example.test',
        ]));

        $this->get(route('github.callback'));

        $user = User::query()->where('email', 'default-role@example.test')->firstOrFail();

        $this->assertTrue($user->hasRole($defaultRole));
    }

    public function test_existing_github_user_is_reused_with_roles_and_permissions_intact(): void
    {
        $permission = Permission::create([
            'name' => 'manage roles',
            'guard_name' => 'web',
        ]);
        $role = Role::create([
            'name' => 'role-administrator',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $user = User::factory()->create(['email' => 'existing@example.test']);
        $user->assignRole($role);

        $this->mockGithubUser($this->socialiteUser([
            'id' => 'github-456',
            'name' => 'Existing User',
            'nickname' => 'existing',
            'email' => $user->email,
        ]));

        $response = $this->get(route('github.callback'));

        $this->assertDatabaseCount('users', 1);
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasRole($role));
        $this->assertTrue($user->fresh()->can('manage roles'));
        $response->assertRedirect('/role-administrator/dashboard')
            ->assertSessionHas('login_action', 'login');
    }

    public function test_inactive_github_user_is_denied_login(): void
    {
        $user = User::factory()->create(['email' => 'inactive@example.test']);
        $user->forceFill(['is_active' => false])->save();

        $this->mockGithubUser($this->socialiteUser([
            'id' => 'github-inactive',
            'name' => 'Inactive User',
            'nickname' => 'inactive',
            'email' => $user->email,
        ]));

        $this->get(route('github.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'oauth' => 'This account is inactive. Contact an administrator for help.',
            ]);

        $this->assertGuest();
    }

    public function test_new_github_user_is_not_granted_privileged_roles_or_permissions(): void
    {
        $permission = Permission::create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);
        $role = Role::create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $this->mockGithubUser($this->socialiteUser([
            'id' => 'github-789',
            'name' => 'New Member',
            'nickname' => 'new-member',
            'email' => 'new-member@example.test',
        ]));

        $this->get(route('github.callback'))->assertRedirect(route('user.home', absolute: false));

        $user = User::query()->where('email', 'new-member@example.test')->firstOrFail();

        $this->assertFalse($user->hasRole($role));
        $this->assertFalse($user->can('manage system permissions'));
    }

    public function test_github_user_without_an_accessible_email_is_rejected(): void
    {
        $this->mockGithubUser($this->socialiteUser([
            'id' => 'github-private-email',
            'name' => 'Private Email',
            'nickname' => 'private-email',
            'email' => null,
        ]));

        $this->get(route('github.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'oauth' => 'This provider account did not return an email address.',
            ]);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_github_callback_failure_returns_a_safe_login_error(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')
            ->once()
            ->andThrow(new \RuntimeException('GitHub provider unavailable'));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('github')
            ->andReturn($provider);

        $this->get(route('github.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'oauth' => 'GitHub sign-in could not be completed. Please try again.',
            ]);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_github_user_without_a_name_or_nickname_is_rejected_safely(): void
    {
        $this->mockGithubUser($this->socialiteUser([
            'id' => 'github-incomplete-profile',
            'name' => null,
            'nickname' => null,
            'email' => 'incomplete@example.test',
        ]));

        $this->get(route('github.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'oauth' => 'GitHub sign-in could not be completed. Please try again.',
            ]);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_github_login_requires_two_factor_verification_when_enabled(): void
    {
        $user = User::factory()->create([
            'email' => 'two-factor@example.test',
            'two_factor_enabled' => true,
            'google2fa_secret' => 'test-secret',
        ]);

        $this->mockGithubUser($this->socialiteUser([
            'id' => 'github-two-factor',
            'name' => 'Two Factor',
            'nickname' => 'two-factor',
            'email' => $user->email,
        ]));

        $this->get(route('github.callback'))
            ->assertRedirect(route('twofactor.verify'))
            ->assertSessionHas('2fa:web:user:id', $user->id)
            ->assertSessionHas('login_action', 'login');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    private function mockGithubUser(SocialiteUser $user): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($user);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('github')
            ->andReturn($provider);
    }

    private function socialiteUser(array $attributes): SocialiteUser
    {
        return (new SocialiteUser)->map($attributes);
    }
}
