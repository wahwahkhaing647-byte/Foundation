<?php

namespace Tests\Feature;

use App\Contracts\ActivityLogInterface;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use App\Repositories\ActivityLogRepository;
use App\Services\ActivityLogService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Database\Seeders\FoundationRbacSeeder;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_records_actor_subject_and_safe_properties_with_created_at_only(): void
    {
        $actor = User::factory()->create();
        $subject = User::factory()->create();
        $this->actingAs($actor);

        $log = app(ActivityLogService::class)->record(
            action: 'Role Assigned',
            module: 'User Management',
            description: 'A role was assigned to a user.',
            subject: $subject,
            properties: [
                'role_name' => 'fund-manager',
                'project_id' => 12,
                'password' => 'secret',
                'otp' => '123456',
                'payment_reference' => 'payment-ref',
                'proof_details' => 'proof path',
                'address' => 'private address',
                'review_note' => 'private note',
            ]
        );

        $this->assertSame($actor->id, $log->user_id);
        $this->assertSame('Role Assigned', $log->action);
        $this->assertSame('User Management', $log->module);
        $this->assertSame('A role was assigned to a user.', $log->description);
        $this->assertSame($subject->getMorphClass(), $log->subject_type);
        $this->assertSame($subject->getKey(), $log->subject_id);
        $this->assertSame(['role_name' => 'fund-manager', 'project_id' => 12], $log->properties);
        $this->assertInstanceOf(CarbonImmutable::class, $log->created_at);
        $this->assertSame($actor->id, $log->actor->id);
        $this->assertSame($subject->id, $log->subject->id);
        $this->assertFalse(Schema::hasColumn('activity_logs', 'updated_at'));
    }

    public function test_log_insert_participates_in_the_current_business_transaction(): void
    {
        $subject = User::factory()->create();
        $originalEmail = $subject->email;
        $rolledBack = false;

        try {
            DB::transaction(function () use ($subject): void {
                DB::table('users')->where('id', $subject->id)->update([
                    'email' => 'transaction-rollback@example.test',
                ]);

                app(ActivityLogService::class)->record(
                    action: 'Critical Operation',
                    module: 'Testing',
                    description: 'This log should roll back with the operation.',
                    subject: $subject
                );

                throw new RuntimeException('Rollback the operation and activity log.');
            });
        } catch (RuntimeException $exception) {
            $rolledBack = true;
            $this->assertSame('Rollback the operation and activity log.', $exception->getMessage());
        }

        $this->assertTrue($rolledBack);
        $this->assertSame($originalEmail, $subject->fresh()->email);
        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'Critical Operation',
            'subject_id' => $subject->id,
        ]);
    }

    public function test_deleting_an_actor_preserves_the_log_and_clears_its_actor(): void
    {
        $actor = User::factory()->create();
        $subject = User::factory()->create();
        $this->actingAs($actor);

        $log = app(ActivityLogService::class)->record(
            action: 'Created',
            module: 'User Management',
            description: 'A user was created.',
            subject: $subject
        );

        $actor->delete();

        $this->assertDatabaseHas('activity_logs', [
            'id' => $log->id,
            'user_id' => null,
        ]);
    }

    public function test_activity_log_model_rejects_updates_and_deletes(): void
    {
        $log = app(ActivityLogService::class)->record(
            action: 'Created',
            module: 'Testing',
            description: 'Immutable record.'
        );

        try {
            $log->update(['description' => 'Changed description.']);
            $this->fail('Updating an activity log should throw.');
        } catch (LogicException $exception) {
            $this->assertSame('Activity log records are immutable.', $exception->getMessage());
        }

        try {
            $log->delete();
            $this->fail('Deleting an activity log should throw.');
        } catch (LogicException $exception) {
            $this->assertSame('Activity log records are immutable.', $exception->getMessage());
        }

        $this->assertDatabaseHas('activity_logs', [
            'id' => $log->id,
            'description' => 'Immutable record.',
        ]);
    }

    public function test_repository_binding_and_pagination_filters_are_available(): void
    {
        $repository = app(ActivityLogInterface::class);
        $this->assertInstanceOf(ActivityLogRepository::class, $repository);
        $this->assertFalse(method_exists($repository, 'update'));
        $this->assertFalse(method_exists($repository, 'delete'));

        $service = app(ActivityLogService::class);
        $service->record('Created', 'Donations', 'Donation created.');
        $service->record('Verified', 'Payments', 'Payment verified.');

        $results = $service->paginate([
            'module' => 'Donations',
            'per_page' => 10,
        ]);

        $this->assertSame(1, $results->total());
        $this->assertSame('Donations', $results->first()->module);
    }

    public function test_activity_history_is_read_only_and_available_only_to_super_admin(): void
    {
        $this->seed(FoundationRbacSeeder::class);
        $superAdminRole = Role::query()->where('name', 'super-admin')->firstOrFail();
        $fundManagerRole = Role::query()->where('name', 'fund-manager')->firstOrFail();
        $assistanceAdminRole = Role::query()->where('name', 'assistance-admin')->firstOrFail();
        $userRole = Role::query()->where('name', 'user')->firstOrFail();
        $this->assertTrue($superAdminRole->hasPermissionTo('view activity logs'));
        $this->assertFalse($fundManagerRole->hasPermissionTo('view activity logs'));
        $this->assertFalse($assistanceAdminRole->hasPermissionTo('view activity logs'));
        $this->assertFalse($userRole->hasPermissionTo('view activity logs'));

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole($superAdminRole);
        $fundManager = User::factory()->create();
        $fundManager->assignRole($fundManagerRole);

        $this->actingAs($superAdmin);
        app(ActivityLogService::class)->record(
            'Role Assigned',
            'User Management',
            'Role assigned to user.',
            $fundManager,
            ['role_name' => 'fund-manager']
        );

        $this->get(route('role.activity-logs.index', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Activity History')
            ->assertSee('name="search"', false)
            ->assertSee('name="action"', false)
            ->assertSee('Role assigned to user.')
            ->assertSee($superAdmin->name);

        $this->get(route('role.activity-logs.index', [
            'roleSlug' => 'super-admin',
            'user_id' => $superAdmin->getKey(),
            'module' => 'User Management',
            'action' => 'Role Assigned',
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
            'search' => 'Role assigned',
        ]))
            ->assertOk()
            ->assertSee('Role assigned to user.');

        $this->get(route('role.activity-logs.index', ['roleSlug' => 'fund-manager']))
            ->assertForbidden();

        $route = app('router')->getRoutes()->getByName('role.activity-logs.index');
        $this->assertNotNull($route);
        $this->assertSame(['GET', 'HEAD'], $route->methods());
        $this->assertNull(app('router')->getRoutes()->getByName('role.activity-logs.update'));
        $this->assertNull(app('router')->getRoutes()->getByName('role.activity-logs.destroy'));
    }
}
