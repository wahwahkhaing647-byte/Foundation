<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Donation;
use App\Models\DonationPayment;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\OperatingExpense;
use App\Models\OperatingExpenseReview;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Repositories\NotificationRecipientRepository;
use App\Repositories\OperatingExpenseRepository;
use App\Services\ActivityLogService;
use App\Services\DonationAllocationCalculator;
use App\Services\GeneralSupportFundTotals;
use App\Services\OperatingExpenses;
use Database\Seeders\FoundationRbacSeeder;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class OperatingExpenseTest extends TestCase
{
    use RefreshDatabase;

    private const OPERATING_EXPENSE_PERMISSION_NAMES = [
        'view operating expenses',
        'create operating expenses',
        'edit operating expenses',
        'review operating expenses',
        'record operating expense payments',
        'view operating expense reports',
    ];

    public function test_expense_master_data_command_creates_only_required_records_idempotently(): void
    {
        $this->artisan('foundation:seed-operating-expense-master-data')->assertSuccessful();
        $this->artisan('foundation:seed-operating-expense-master-data')->assertSuccessful();

        $categories = MasterDataCategory::query()
            ->whereIn('key', ['operating-expense-category', 'operating-expense-status'])
            ->orderBy('key')
            ->get(['key', 'name', 'description', 'sort_order', 'is_active'])
            ->map(static fn (MasterDataCategory $category): array => [
                $category->key,
                $category->name,
                $category->description,
                $category->sort_order,
                $category->is_active,
            ])
            ->all();

        $this->assertSame([
            [
                'operating-expense-category',
                'Operating Expense Category',
                'Categories used to classify foundation operating expenses.',
                15,
                true,
            ],
            [
                'operating-expense-status',
                'Operating Expense Status',
                'Workflow statuses for operating expense records.',
                16,
                true,
            ],
        ], $categories);

        $expectedItems = [
            'operating-expense-category' => [
                ['salaries-wages', 'Salaries & Wages', 'Salaries & Wages'],
                ['hosting-domain', 'Hosting & Domain', 'Hosting & Domain'],
                ['internet-communication', 'Internet & Communication', 'Internet & Communication'],
                ['transportation', 'Transportation', 'Transportation'],
                ['office-supplies', 'Office Supplies', 'Office Supplies'],
                ['utilities', 'Utilities', 'Utilities'],
                ['banking-fees', 'Banking Fees', 'Banking Fees'],
                ['volunteer-support', 'Volunteer Support', 'Volunteer Support'],
                ['volunteer-reimbursement', 'Volunteer Reimbursement', 'Volunteer Reimbursement'],
                ['other-operating-expenses', 'Other Operating Expenses', 'Other Operating Expenses'],
            ],
            'operating-expense-status' => [
                ['draft', 'Draft', 'Draft'],
                ['pending', 'Pending', 'Pending'],
                ['approved', 'Approved', 'Approved'],
                ['rejected', 'Rejected', 'Rejected'],
                ['paid', 'Paid', 'Paid'],
                ['cancelled', 'Cancelled', 'Cancelled'],
            ],
        ];

        foreach ($expectedItems as $categoryKey => $items) {
            $categoryId = MasterDataCategory::query()->where('key', $categoryKey)->value('id');
            $actualItems = MasterDataItem::query()
                ->where('master_data_category_id', $categoryId)
                ->orderBy('sort_order')
                ->get(['key', 'value', 'label', 'sort_order', 'is_active'])
                ->map(static fn (MasterDataItem $item): array => [
                    $item->key,
                    $item->value,
                    $item->label,
                    $item->sort_order,
                    $item->is_active,
                ])
                ->all();

            $this->assertSame(
                array_map(
                    static fn (array $item, int $index): array => [...$item, $index + 1, true],
                    $items,
                    array_keys($items)
                ),
                $actualItems
            );
        }

        $this->assertSame(2, MasterDataCategory::query()
            ->whereIn('key', ['operating-expense-category', 'operating-expense-status'])
            ->count());
        $this->assertSame(10, MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-category'))
            ->count());
        $this->assertSame(6, MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-status'))
            ->count());
    }

    public function test_expense_master_data_command_preserves_existing_and_unrelated_records(): void
    {
        $projectStatusCategory = MasterDataCategory::query()->create([
            'key' => 'project-status',
            'name' => 'Project Status',
            'is_active' => true,
        ]);
        $projectStatusIds = [];
        foreach (['active', 'inactive', 'planning'] as $key) {
            $projectStatusIds[$key] = MasterDataItem::query()->create([
                'master_data_category_id' => $projectStatusCategory->getKey(),
                'key' => $key,
                'value' => ucfirst($key),
                'label' => ucfirst($key),
                'is_active' => true,
            ])->getKey();
        }

        $categoryStatus = MasterDataCategory::query()->create([
            'key' => 'category-status',
            'name' => 'Category Status',
            'is_active' => true,
        ]);
        foreach (['active', 'inactive'] as $key) {
            MasterDataItem::query()->create([
                'master_data_category_id' => $categoryStatus->getKey(),
                'key' => $key,
                'value' => ucfirst($key),
                'label' => ucfirst($key),
                'is_active' => true,
            ]);
        }

        $legacyStatus = MasterDataCategory::query()->create([
            'key' => 'status',
            'name' => 'General Status',
            'is_active' => true,
        ]);
        $legacyActiveStatus = MasterDataItem::query()->create([
            'master_data_category_id' => $legacyStatus->getKey(),
            'key' => 'active',
            'value' => 'Legacy Active',
            'label' => 'Legacy Active',
            'is_active' => true,
        ]);

        $project = Project::factory()->create([
            'status_id' => $projectStatusIds['planning'],
        ]);
        $category = Category::factory()->create([
            'status_id' => $legacyActiveStatus->getKey(),
        ]);

        $existingExpenseCategory = MasterDataCategory::query()->create([
            'key' => 'operating-expense-category',
            'name' => 'Existing Expense Category',
            'description' => 'Keep this category unchanged.',
            'sort_order' => 91,
            'is_active' => false,
        ]);
        $existingExpenseItem = MasterDataItem::query()->create([
            'master_data_category_id' => $existingExpenseCategory->getKey(),
            'key' => 'hosting-domain',
            'value' => 'Existing Hosting Value',
            'label' => 'Existing Hosting Label',
            'description' => 'Keep this item unchanged.',
            'sort_order' => 92,
            'is_active' => false,
        ]);
        $unrelatedCategory = MasterDataCategory::query()->create([
            'key' => 'unrelated-category',
            'name' => 'Unrelated Category',
            'description' => 'Unrelated record.',
            'sort_order' => 93,
            'is_active' => true,
        ]);
        $unrelatedItem = MasterDataItem::query()->create([
            'master_data_category_id' => $unrelatedCategory->getKey(),
            'key' => 'unrelated-item',
            'value' => 'Unrelated Value',
            'label' => 'Unrelated Label',
            'description' => 'Unrelated item.',
            'sort_order' => 94,
            'is_active' => true,
        ]);

        $categorySnapshot = DB::table('master_data_categories')
            ->orderBy('id')
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();
        $itemSnapshot = DB::table('master_data_items')
            ->orderBy('id')
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();
        $projectStatusId = $project->status_id;
        $categoryStatusId = $category->status_id;

        $this->artisan('foundation:seed-operating-expense-master-data')->assertSuccessful();

        $this->assertSame($projectStatusId, $project->fresh()->status_id);
        $this->assertSame($categoryStatusId, $category->fresh()->status_id);
        $this->assertSame(
            $categorySnapshot,
            DB::table('master_data_categories')
                ->whereIn('id', array_column($categorySnapshot, 'id'))
                ->orderBy('id')
                ->get()
                ->map(static fn (object $row): array => (array) $row)
                ->all()
        );
        $this->assertSame(
            $itemSnapshot,
            DB::table('master_data_items')
                ->whereIn('id', array_column($itemSnapshot, 'id'))
                ->orderBy('id')
                ->get()
                ->map(static fn (object $row): array => (array) $row)
                ->all()
        );
    }

    public function test_expense_permission_setup_fails_without_super_admin_and_rolls_back_permissions(): void
    {
        Role::query()->firstOrCreate([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        Role::query()
            ->where('name', 'super-admin')
            ->where('guard_name', 'web')
            ->delete();

        $this->assertSame(0, Permission::query()
            ->whereIn('name', self::OPERATING_EXPENSE_PERMISSION_NAMES)
            ->where('guard_name', 'web')
            ->count());

        try {
            app(FoundationRbacSeeder::class)->seedOperatingExpensePermissionsOnly();
            $this->fail('Expense permission setup must fail when Super Admin is missing.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Required role [super-admin] with the web guard does not exist.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseMissing('roles', [
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $this->assertSame(0, Permission::query()
            ->whereIn('name', self::OPERATING_EXPENSE_PERMISSION_NAMES)
            ->where('guard_name', 'web')
            ->count());
    }

    public function test_expense_permission_setup_fails_without_fund_manager_and_rolls_back_permissions(): void
    {
        Role::query()->firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        Role::query()
            ->where('name', 'fund-manager')
            ->where('guard_name', 'web')
            ->delete();

        $this->assertSame(0, Permission::query()
            ->whereIn('name', self::OPERATING_EXPENSE_PERMISSION_NAMES)
            ->where('guard_name', 'web')
            ->count());

        try {
            app(FoundationRbacSeeder::class)->seedOperatingExpensePermissionsOnly();
            $this->fail('Expense permission setup must fail when Fund Manager is missing.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Required role [fund-manager] with the web guard does not exist.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseMissing('roles', [
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $this->assertSame(0, Permission::query()
            ->whereIn('name', self::OPERATING_EXPENSE_PERMISSION_NAMES)
            ->where('guard_name', 'web')
            ->count());
    }

    public function test_expense_permission_setup_preserves_all_existing_sample_account_data_and_roles(): void
    {
        $roleNames = ['super-admin', 'assistant-admin', 'fund-manager', 'user'];
        $roles = collect($roleNames)->mapWithKeys(static fn (string $roleName): array => [
            $roleName => Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]),
        ]);
        $customRole = Role::query()->firstOrCreate([
            'name' => 'sample-account-custom-role',
            'guard_name' => 'web',
        ]);

        $samples = [
            ['admin.rbac1331@gmail.com', 'super-admin'],
            ['users.rbac1331@gmail.com', 'assistant-admin'],
            ['roles.rbac1331@gmail.com', 'fund-manager'],
            ['permissions.rbac1331@gmail.com', 'user'],
            ['member.rbac1331@gmail.com', 'user'],
        ];

        foreach ($samples as $index => [$email, $roleName]) {
            $sample = User::factory()->create([
                'email' => $email,
                'first_name' => "Existing{$index}",
                'middle_name' => "Profile{$index}",
                'last_name' => "Account{$index}",
                'email_verified_at' => '2025-01-02 03:04:05',
                'created_at' => '2024-01-02 03:04:05',
                'updated_at' => '2024-02-03 04:05:06',
            ]);
            $sample->assignRole([$roles->get($roleName), $customRole]);
        }

        $sampleIds = User::query()->whereIn('email', array_column($samples, 0))->pluck('id');
        $userSnapshot = DB::table('users')
            ->whereIn('id', $sampleIds)
            ->orderBy('id')
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();
        $roleSnapshot = DB::table('model_has_roles')
            ->where('model_type', User::class)
            ->whereIn('model_id', $sampleIds)
            ->orderBy('model_id')
            ->orderBy('role_id')
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();

        $this->artisan('foundation:seed-operating-expense-permissions')->assertSuccessful();

        $this->assertSame($userSnapshot, DB::table('users')
            ->whereIn('id', $sampleIds)
            ->orderBy('id')
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all());
        $this->assertSame($roleSnapshot, DB::table('model_has_roles')
            ->where('model_type', User::class)
            ->whereIn('model_id', $sampleIds)
            ->orderBy('model_id')
            ->orderBy('role_id')
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all());
    }

    public function test_expense_permission_command_changes_only_expense_permissions_and_is_idempotent(): void
    {
        $fundManager = Role::query()->firstOrCreate([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $superAdmin = Role::query()->firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $assistanceAdmin = Role::query()->firstOrCreate([
            'name' => 'assistant-admin',
            'guard_name' => 'web',
        ]);
        $normalUserRole = Role::query()->firstOrCreate([
            'name' => 'user',
            'guard_name' => 'web',
        ]);
        $customRole = Role::query()->create([
            'name' => 'custom-preserved-role',
            'guard_name' => 'web',
        ]);

        $customPermission = Permission::query()->create([
            'name' => 'custom-role-permission-preserved',
            'guard_name' => 'web',
        ]);
        $fundManager->givePermissionTo($customPermission);
        $superAdmin->givePermissionTo($customPermission);
        $assistanceAdmin->givePermissionTo($customPermission);

        $existingUser = User::factory()->create();
        $existingUser->assignRole([$normalUserRole, $customRole]);
        $directPermission = Permission::query()->create([
            'name' => 'custom-direct-permission-preserved',
            'guard_name' => 'web',
        ]);
        $existingUser->givePermissionTo($directPermission);

        $sampleAccount = User::factory()->create([
            'email' => 'member.rbac1331@gmail.com',
            'first_name' => 'Existing',
            'last_name' => 'Member',
            'email_verified_at' => '2025-01-02 03:04:05',
        ]);
        $sampleAccount->assignRole($normalUserRole);

        $this->artisan('foundation:seed-operating-expense-permissions')->assertSuccessful();
        $this->artisan('foundation:seed-operating-expense-permissions')->assertSuccessful();

        foreach (self::OPERATING_EXPENSE_PERMISSION_NAMES as $permissionName) {
            $this->assertSame(
                1,
                Permission::query()
                    ->where('name', $permissionName)
                    ->where('guard_name', 'web')
                    ->count()
            );
        }

        $this->assertSame([
            'create operating expenses',
            'edit operating expenses',
            'record operating expense payments',
            'view operating expense reports',
            'view operating expenses',
        ], $fundManager->fresh()->permissions
            ->whereIn('name', self::OPERATING_EXPENSE_PERMISSION_NAMES)
            ->pluck('name')
            ->sort()
            ->values()
            ->all());
        $this->assertSame([
            'review operating expenses',
            'view operating expense reports',
            'view operating expenses',
        ], $superAdmin->fresh()->permissions
            ->whereIn('name', self::OPERATING_EXPENSE_PERMISSION_NAMES)
            ->pluck('name')
            ->sort()
            ->values()
            ->all());
        $this->assertFalse($assistanceAdmin->fresh()->hasAnyPermission(
            self::OPERATING_EXPENSE_PERMISSION_NAMES
        ));
        $this->assertFalse($normalUserRole->fresh()->hasAnyPermission(
            self::OPERATING_EXPENSE_PERMISSION_NAMES
        ));

        $this->assertTrue($fundManager->fresh()->hasPermissionTo($customPermission));
        $this->assertTrue($superAdmin->fresh()->hasPermissionTo($customPermission));
        $this->assertTrue($assistanceAdmin->fresh()->hasPermissionTo($customPermission));
        $this->assertTrue($existingUser->fresh()->hasDirectPermission($directPermission));
        $this->assertTrue($existingUser->fresh()->hasAllRoles([$normalUserRole, $customRole]));
        $this->assertSame('Existing', $sampleAccount->fresh()->first_name);
        $this->assertSame('Member', $sampleAccount->fresh()->last_name);
        $this->assertNotNull($sampleAccount->fresh()->email_verified_at);
        $this->assertTrue($sampleAccount->fresh()->hasRole($normalUserRole));
        $this->assertSame(1, User::query()->where('email', 'member.rbac1331@gmail.com')->count());
        $this->assertSame(0, User::query()->where('email', 'admin.rbac1331@gmail.com')->count());
        $this->assertSame(0, Permission::query()->where('name', 'manage users')->count());
        $this->assertSame(0, Permission::query()->where('name', 'view categories')->count());
    }

    public function test_foundation_seeder_assigns_expense_permissions_additively_and_is_idempotent(): void
    {
        $fundManager = Role::query()->firstOrCreate([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $superAdmin = Role::query()->firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $assistanceAdmin = Role::query()->firstOrCreate([
            'name' => 'assistant-admin',
            'guard_name' => 'web',
        ]);
        $normalUserRole = Role::query()->firstOrCreate([
            'name' => 'user',
            'guard_name' => 'web',
        ]);

        $fundManagerCustom = Permission::query()->create([
            'name' => 'custom-fund-manager-preserved',
            'guard_name' => 'web',
        ]);
        $memberOnlyPermission = Permission::query()->create([
            'name' => 'donate',
            'guard_name' => 'web',
        ]);
        $superAdminCustom = Permission::query()->create([
            'name' => 'custom-super-admin-preserved',
            'guard_name' => 'web',
        ]);
        $fundManager->givePermissionTo($fundManagerCustom);
        $fundManager->givePermissionTo($memberOnlyPermission);
        $superAdmin->givePermissionTo($superAdminCustom);

        $directUser = User::factory()->create();
        $directPermission = Permission::query()->create([
            'name' => 'custom-direct-user-preserved',
            'guard_name' => 'web',
        ]);
        $directUser->givePermissionTo($directPermission);

        $staffUser = User::factory()->create();
        $staffUser->assignRole($fundManager);
        $staffUser->givePermissionTo($memberOnlyPermission);

        $memberSample = User::factory()->create([
            'email' => 'member.rbac1331@gmail.com',
        ]);
        $extraPreservedRole = Role::query()->firstOrCreate([
            'name' => 'custom-preserved-user-role',
            'guard_name' => 'web',
        ]);
        $memberSample->assignRole([$normalUserRole, $extraPreservedRole]);

        $this->seed(FoundationRbacSeeder::class);
        $this->seed(FoundationRbacSeeder::class);

        foreach (self::OPERATING_EXPENSE_PERMISSION_NAMES as $permissionName) {
            $this->assertSame(
                1,
                Permission::query()
                    ->where('name', $permissionName)
                    ->where('guard_name', 'web')
                    ->count()
            );
        }

        $this->assertSame([
            'create operating expenses',
            'edit operating expenses',
            'record operating expense payments',
            'view operating expense reports',
            'view operating expenses',
        ], $fundManager->fresh()->permissions
            ->whereIn('name', self::OPERATING_EXPENSE_PERMISSION_NAMES)
            ->pluck('name')
            ->sort()
            ->values()
            ->all());
        $this->assertTrue($fundManager->fresh()->hasPermissionTo($fundManagerCustom));
        $this->assertFalse($fundManager->fresh()->hasPermissionTo($memberOnlyPermission));

        $this->assertSame([
            'review operating expenses',
            'view operating expense reports',
            'view operating expenses',
        ], $superAdmin->fresh()->permissions
            ->whereIn('name', self::OPERATING_EXPENSE_PERMISSION_NAMES)
            ->pluck('name')
            ->sort()
            ->values()
            ->all());
        $this->assertTrue($superAdmin->fresh()->hasPermissionTo($superAdminCustom));

        $this->assertFalse($assistanceAdmin->fresh()->hasAnyPermission(
            self::OPERATING_EXPENSE_PERMISSION_NAMES
        ));
        $this->assertFalse($normalUserRole->fresh()->hasAnyPermission(
            self::OPERATING_EXPENSE_PERMISSION_NAMES
        ));
        $this->assertTrue($directUser->fresh()->hasDirectPermission($directPermission));
        $this->assertFalse($staffUser->fresh()->hasDirectPermission($memberOnlyPermission));
        $this->assertTrue(
            $memberSample->fresh()->hasRole($extraPreservedRole),
            'Foundation seeder must preserve existing roles on sample accounts.'
        );

        $fundManagerUser = User::factory()->create();
        $fundManagerUser->assignRole($fundManager);
        $superAdminUser = User::factory()->create();
        $superAdminUser->assignRole($superAdmin);

        $this->actingAs($superAdminUser)
            ->get(route('role.operating-expenses.index', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Operating Expenses');
        $this->actingAs($fundManagerUser)
            ->get(route('role.operating-expenses.index', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('Operating Expenses');
        $assistanceUser = User::factory()->create();
        $assistanceUser->assignRole($assistanceAdmin);
        $this->actingAs($assistanceUser)
            ->get(route('role.operating-expenses.index', ['roleSlug' => 'assistant-admin']))
            ->assertForbidden()
            ->assertDontSee('Operating Expenses');
    }

    public function test_fund_manager_can_create_submit_and_pay_super_admin_can_approve_only_for_other_creator(): void
    {
        Storage::fake('private');
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);
        $this->ensureGeneralSupportIncome(1000000);

        $fundManager = $this->userWithRole('fund-manager');
        $superAdmin = $this->userWithRole('super-admin');
        $category = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-category'))
            ->where('key', 'hosting-domain')
            ->firstOrFail();

        $createResponse = $this->actingAs($fundManager)
            ->post(route('role.operating-expenses.store', ['roleSlug' => 'fund-manager']), [
                'category_id' => $category->id,
                'title' => 'Annual hosting',
                'description' => 'Hosting and domain renewal.',
                'amount' => 250000,
                'expense_date' => '2026-12-23',
                'payee_name' => 'Example Hosting',
                'payee_reference' => 'HOST-123',
                'supporting_documents' => [
                    UploadedFile::fake()->image('hosting-invoice.png'),
                    UploadedFile::fake()->image('hosting-quote.png'),
                ],
            ]);
        $createResponse->assertRedirect();
        $createResponse->assertSessionHasNoErrors();

        $expense = OperatingExpense::query()->firstOrFail();
        $this->assertSame('draft', $expense->status?->key);
        $loadedExpense = app(OperatingExpenseRepository::class)->findForReview($expense->id);
        $this->assertTrue($loadedExpense->relationLoaded('category'));
        $this->assertTrue($loadedExpense->relationLoaded('status'));
        $this->assertTrue($loadedExpense->relationLoaded('creator'));
        $this->assertTrue($loadedExpense->relationLoaded('media'));
        $this->assertCount(2, $loadedExpense->media);
        foreach ($loadedExpense->media as $document) {
            Storage::disk('private')->assertExists($document->url);
        }

        $this->actingAs($fundManager)
            ->post(route('role.operating-expenses.submit', [
                'roleSlug' => 'fund-manager',
                'operatingExpense' => $expense->id,
            ]))
            ->assertRedirect();
        $this->assertSame('pending', $expense->fresh()->status?->key);
        $submittedNotification = $superAdmin->notifications()
            ->where('data->event', 'operating_expense.pending')
            ->first();
        $this->assertNotNull($submittedNotification);
        $this->assertSame(
            URL::signedRoute('operating-expense-notifications.action', [
                'recipient' => $superAdmin->getKey(),
                'operatingExpense' => $expense->getKey(),
                'action' => 'review',
            ]),
            (string) data_get($submittedNotification->data, 'action_url')
        );

        $this->actingAs($superAdmin)
            ->withSession(['active_role_id' => $superAdmin->roles()->firstOrFail()->getKey()])
            ->patch(route('role.operating-expenses.review', [
                'roleSlug' => 'super-admin',
                'operatingExpense' => $expense->id,
            ]), [
                'decision' => 'approved',
                'review_note' => 'Approved for payment.',
            ])
            ->assertRedirect();
        $this->assertSame('approved', $expense->fresh()->status?->key);
        $this->assertDatabaseCount('operating_expense_reviews', 1);

        $this->actingAs($fundManager)
            ->get(route('role.operating-expenses.show', [
                'roleSlug' => 'fund-manager',
                'operatingExpense' => $expense->id,
            ]))
            ->assertOk()
            ->assertSee(
                'id="paid-amount" name="amount" type="text" inputmode="numeric" required readonly',
                false
            )
            ->assertSee('The amount is fixed to the approved expense amount.');

        $this->actingAs($fundManager)
            ->post(route('role.operating-expenses.payment', [
                'roleSlug' => 'fund-manager',
                'operatingExpense' => $expense->id,
            ]), [
                'amount' => 250000,
                'payment_method' => 'bank_transfer',
                'payment_date' => '2026-12-23',
                'transaction_reference' => str_repeat('T', 255),
                'payment_provider' => 'KBZ Bank',
                'notes' => 'Annual hosting paid.',
                'payment_proof' => UploadedFile::fake()->image('hosting-proof.png'),
            ])
            ->assertRedirect();

        $expense = $expense->fresh();
        $this->assertSame('paid', $expense->status?->key);
        $this->assertDatabaseCount('operating_expense_payments', 1);
        $this->assertCount(2, $expense->media);
        $this->assertCount(1, $expense->payment->media);
        $this->assertNotSame(
            $expense->media->first()->mediable_type,
            $expense->payment->media->first()->mediable_type
        );
        $this->assertDatabaseHas('operating_expense_payments', [
            'operating_expense_id' => $expense->id,
            'amount' => '250000.00',
            'recorded_by' => $fundManager->id,
            'transaction_reference' => str_repeat('T', 255),
        ]);
        $this->assertSame('250000.00', app(OperatingExpenseRepository::class)->summary()['paid_total']);
        $this->assertSame('750000.00', app(GeneralSupportFundTotals::class)->currentBalances()['general_support_balance']);
        $this->assertSame('750000.00', app(GeneralSupportFundTotals::class)->currentBalances()['available_to_approve']);
        $paidNotification = $fundManager->notifications()
            ->where('data->event', 'operating_expense.paid')
            ->first();
        $this->assertNotNull($paidNotification);
        $this->assertSame(
            URL::signedRoute('operating-expense-notifications.action', [
                'recipient' => $fundManager->getKey(),
                'operatingExpense' => $expense->getKey(),
                'action' => 'view',
            ]),
            (string) data_get($paidNotification->data, 'action_url')
        );
        $paidLog = ActivityLog::query()
            ->where('module', 'Operating Expense')
            ->where('action', 'Paid')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(str_repeat('T', 255), data_get($paidLog->properties, 'transaction_reference'));

        $this->actingAs($fundManager)
            ->post(route('role.operating-expenses.payment', [
                'roleSlug' => 'fund-manager',
                'operatingExpense' => $expense->id,
            ]), [
                'amount' => 250000,
                'payment_method' => 'bank_transfer',
                'payment_date' => '2026-12-23',
                'payment_proof' => UploadedFile::fake()->image('duplicate-proof.png'),
            ])
            ->assertForbidden();
        $this->assertDatabaseCount('operating_expense_payments', 1);
    }

    public function test_insufficient_funds_block_submission_without_changing_the_draft(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);
        $this->ensureGeneralSupportIncome(100000);
        $fundManager = $this->userWithRole('fund-manager');
        $expense = $this->expenseInStatus($fundManager, 150000, 'draft');

        try {
            app(OperatingExpenses::class)->submit($expense->getKey(), $fundManager);
            $this->fail('An expense exceeding available General Support funds must not be submitted.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('MMK 50,000', $exception->errors()['expense'][0]);
        }

        $this->assertSame('draft', $expense->fresh()->status?->key);
        $this->assertNull($expense->fresh()->submitted_at);
        $this->assertSame('100000.00', app(GeneralSupportFundTotals::class)->currentBalances()['available_to_approve']);
    }

    public function test_each_approval_rechecks_funds_and_reserves_approved_unpaid_expenses(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);
        $this->ensureGeneralSupportIncome(100000);
        $fundManager = $this->userWithRole('fund-manager');
        $superAdmin = $this->userWithRole('super-admin');
        $first = $this->expenseInStatus($fundManager, 60000, 'pending');
        $second = $this->expenseInStatus($fundManager, 60000, 'pending');

        app(OperatingExpenses::class)->review($first->getKey(), $superAdmin, 'approved');
        $this->assertSame('40000.00', app(GeneralSupportFundTotals::class)->currentBalances()['available_to_approve']);

        try {
            app(OperatingExpenses::class)->review($second->getKey(), $superAdmin, 'approved');
            $this->fail('A second approval must not spend already reserved funds.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('MMK 20,000', $exception->errors()['expense'][0]);
        }

        $this->assertSame('approved', $first->fresh()->status?->key);
        $this->assertSame('pending', $second->fresh()->status?->key);
    }

    public function test_payment_is_blocked_when_approved_reservations_exceed_current_funds(): void
    {
        Storage::fake('private');
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);
        $this->ensureGeneralSupportIncome(100000);
        $fundManager = $this->userWithRole('fund-manager');
        $first = $this->expenseInStatus($fundManager, 60000, 'approved');
        $second = $this->expenseInStatus($fundManager, 50000, 'approved');

        try {
            app(OperatingExpenses::class)->recordPayment($first->getKey(), $fundManager, [
                'amount' => 60000,
                'payment_method' => 'cash',
                'payment_date' => today()->toDateString(),
                'payment_proof' => UploadedFile::fake()->image('insufficient-proof.png'),
            ]);
            $this->fail('Payment must not proceed while approved reservations exceed the General Support balance.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('MMK 10,000', $exception->errors()['expense'][0]);
        }

        $this->assertSame('approved', $first->fresh()->status?->key);
        $this->assertSame('approved', $second->fresh()->status?->key);
        $this->assertDatabaseCount('operating_expense_payments', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_supporting_documents_can_be_preserved_added_removed_and_downloaded_only_for_their_expense(): void
    {
        Storage::fake('private');
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);
        $this->ensureGeneralSupportIncome(100000);
        $fundManager = $this->userWithRole('fund-manager');
        $category = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-category'))
            ->where('key', 'hosting-domain')
            ->firstOrFail();
        $roleSlug = 'fund-manager';

        $this->actingAs($fundManager)
            ->get(route('role.operating-expenses.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('Supporting documents (optional)')
            ->assertSee('multiple')
            ->assertSee('value="1000"', false)
            ->assertSee('min="1000" step="1000"', false);

        $this->post(route('role.operating-expenses.store', ['roleSlug' => $roleSlug]), [
            'category_id' => $category->getKey(),
            'title' => 'Hosting invoice',
            'description' => 'Annual hosting documents.',
            'amount' => 20000,
            'expense_date' => '2026-12-23',
            'payee_name' => 'Hosting Provider',
            'supporting_documents' => [
                UploadedFile::fake()->image('invoice.png'),
                UploadedFile::fake()->image('quote.png'),
            ],
        ])->assertRedirect();

        $expense = OperatingExpense::query()->latest('id')->firstOrFail();
        $documents = $expense->media()->orderBy('id')->get();
        $this->assertCount(2, $documents);
        $this->assertSame(['invoice.png', 'quote.png'], $documents->pluck('original_filename')->all());
        $initialPaths = $documents->pluck('url')->all();
        foreach ($initialPaths as $path) {
            Storage::disk('private')->assertExists($path);
        }

        $this->get(route('role.operating-expenses.edit', [
            'roleSlug' => $roleSlug,
            'operatingExpense' => $expense->getKey(),
        ]))->assertOk()
            ->assertSee('Existing supporting documents')
            ->assertSee('invoice.png')
            ->assertSee('quote.png')
            ->assertSee('Remove')
            ->assertSee('New files selected')
            ->assertSee('Add more supporting documents');

        $this->put(route('role.operating-expenses.update', [
            'roleSlug' => $roleSlug,
            'operatingExpense' => $expense->getKey(),
        ]), [
            'category_id' => $category->getKey(),
            'title' => 'Hosting invoice revised',
            'description' => 'Updated description.',
            'amount' => 21000,
            'expense_date' => '2026-12-23',
            'payee_name' => 'Hosting Provider',
        ])->assertRedirect();
        $this->assertSame($initialPaths, $expense->media()->orderBy('id')->pluck('url')->all());
        foreach ($initialPaths as $path) {
            Storage::disk('private')->assertExists($path);
        }

        $this->put(route('role.operating-expenses.update', [
            'roleSlug' => $roleSlug,
            'operatingExpense' => $expense->getKey(),
        ]), [
            'category_id' => $category->getKey(),
            'title' => 'Hosting invoice revised',
            'description' => 'Updated description.',
            'amount' => 21000,
            'expense_date' => '2026-12-23',
            'payee_name' => 'Hosting Provider',
            'supporting_documents' => [UploadedFile::fake()->image('receipt.png')],
        ])->assertRedirect();
        $this->assertCount(3, $expense->media()->get());
        foreach ($initialPaths as $path) {
            Storage::disk('private')->assertExists($path);
        }

        $documents = $expense->media()->orderBy('id')->get();
        $removedDocument = $documents->firstWhere('original_filename', 'quote.png');
        $remainingDocuments = $documents->where('id', '!=', $removedDocument->getKey());
        $this->put(route('role.operating-expenses.update', [
            'roleSlug' => $roleSlug,
            'operatingExpense' => $expense->getKey(),
        ]), [
            'category_id' => $category->getKey(),
            'title' => 'Hosting invoice revised',
            'description' => 'Updated description.',
            'amount' => 21000,
            'expense_date' => '2026-12-23',
            'payee_name' => 'Hosting Provider',
            'remove_supporting_documents' => [$removedDocument->getKey()],
        ])->assertRedirect();
        $this->assertDatabaseMissing('media', ['id' => $removedDocument->getKey()]);
        Storage::disk('private')->assertMissing($removedDocument->url);
        $this->assertCount(2, $expense->media()->get());
        foreach ($remainingDocuments->pluck('url') as $path) {
            Storage::disk('private')->assertExists($path);
        }

        $remainingDocument = $expense->media()->firstOrFail();
        $this->put(route('role.operating-expenses.update', [
            'roleSlug' => $roleSlug,
            'operatingExpense' => $expense->getKey(),
        ]), [
            'category_id' => $category->getKey(),
            'title' => 'Hosting invoice revised',
            'description' => 'Updated description.',
            'amount' => 0,
            'expense_date' => '2026-12-23',
            'payee_name' => 'Hosting Provider',
            'remove_supporting_documents' => [$remainingDocument->getKey()],
        ])->assertSessionHasErrors('amount');
        $this->assertDatabaseHas('media', ['id' => $remainingDocument->getKey()]);
        Storage::disk('private')->assertExists($remainingDocument->url);

        $this->put(route('role.operating-expenses.update', [
            'roleSlug' => $roleSlug,
            'operatingExpense' => $expense->getKey(),
        ]), [
            'category_id' => $category->getKey(),
            'title' => 'Hosting invoice revised',
            'description' => 'Updated description.',
            'amount' => 20500,
            'expense_date' => '2026-12-23',
            'payee_name' => 'Hosting Provider',
        ])->assertSessionHasErrors('amount');

        $this->put(route('role.operating-expenses.update', [
            'roleSlug' => $roleSlug,
            'operatingExpense' => $expense->getKey(),
        ]), [
            'category_id' => $category->getKey(),
            'title' => 'Hosting invoice revised',
            'description' => 'Updated description.',
            'amount' => 21000,
            'expense_date' => '2026-12-23',
            'payee_name' => 'Hosting Provider',
            'remove_supporting_documents' => [$remainingDocument->getKey()],
            'supporting_documents' => [
                UploadedFile::fake()->create('unsupported.exe', 10, 'application/x-msdownload'),
            ],
        ])->assertSessionHasErrors('supporting_documents.0');
        $this->assertDatabaseHas('media', ['id' => $remainingDocument->getKey()]);
        Storage::disk('private')->assertExists($remainingDocument->url);

        $this->post(route('role.operating-expenses.store', ['roleSlug' => $roleSlug]), [
            'category_id' => $category->getKey(),
            'title' => 'Another expense',
            'description' => 'Different expense documents.',
            'amount' => 20000,
            'expense_date' => '2026-12-23',
            'payee_name' => 'Another Provider',
            'supporting_documents' => [UploadedFile::fake()->image('other-expense.png')],
        ])->assertRedirect();
        $otherExpense = OperatingExpense::query()->latest('id')->firstOrFail();
        $otherDocument = $otherExpense->media()->firstOrFail();

        $this->get(route('role.operating-expenses.supporting-document', [
            'roleSlug' => $roleSlug,
            'operatingExpense' => $expense->getKey(),
            'media' => $otherDocument->getKey(),
        ]))->assertNotFound();

        $this->get(route('role.operating-expenses.supporting-document', [
            'roleSlug' => $roleSlug,
            'operatingExpense' => $expense->getKey(),
            'media' => $remainingDocument->getKey(),
        ]))->assertOk();
    }

    public function test_failed_expense_update_rolls_back_document_removals_and_new_uploads(): void
    {
        Storage::fake('private');
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);
        $fundManager = $this->userWithRole('fund-manager');
        $expense = $this->expenseInStatus($fundManager, 20000, 'draft');
        $existingPath = 'operating-expenses/existing-support.png';
        Storage::disk('private')->put($existingPath, 'existing file');
        $existingDocument = $expense->media()->create([
            'url' => $existingPath,
            'original_filename' => 'existing-support.png',
            'mime_type' => 'image/png',
            'size' => 13,
            'uploaded_at' => now(),
        ]);
        $newFile = UploadedFile::fake()->image('new-support.png');
        $activityLogs = \Mockery::mock(ActivityLogService::class);
        $activityLogs->shouldReceive('record')->once()->andThrow(new RuntimeException('Activity logging failed.'));
        $this->app->instance(ActivityLogService::class, $activityLogs);

        try {
            app(OperatingExpenses::class)->update($expense->getKey(), $fundManager, [
                'category_id' => $expense->category_id,
                'title' => $expense->title,
                'description' => $expense->description,
                'amount' => 20000,
                'expense_date' => $expense->expense_date->toDateString(),
                'payee_name' => $expense->payee_name,
                'remove_supporting_documents' => [$existingDocument->getKey()],
                'supporting_documents' => [$newFile],
            ]);
            $this->fail('The update should fail when activity logging fails.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Activity logging failed.', $exception->getMessage());
        }

        $this->assertDatabaseHas('media', ['id' => $existingDocument->getKey()]);
        Storage::disk('private')->assertExists($existingPath);
        $this->assertCount(1, $expense->media()->get());
        $this->assertSame([$existingPath], Storage::disk('private')->allFiles());
    }

    public function test_supporting_documents_cannot_be_changed_after_approval_or_downloaded_without_permission(): void
    {
        Storage::fake('private');
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);
        $fundManager = $this->userWithRole('fund-manager');
        $expense = $this->expenseInStatus($fundManager, 20000, 'approved');
        $path = 'operating-expenses/approved-document.png';
        Storage::disk('private')->put($path, 'approved document');
        $document = $expense->media()->create([
            'url' => $path,
            'original_filename' => 'approved-document.png',
            'mime_type' => 'image/png',
            'size' => 18,
            'uploaded_at' => now(),
        ]);

        $this->actingAs($fundManager)
            ->put(route('role.operating-expenses.update', [
                'roleSlug' => 'fund-manager',
                'operatingExpense' => $expense->getKey(),
            ]), [
                'category_id' => $expense->category_id,
                'title' => $expense->title,
                'description' => $expense->description,
                'amount' => 20000,
                'expense_date' => $expense->expense_date->toDateString(),
                'payee_name' => $expense->payee_name,
                'remove_supporting_documents' => [$document->getKey()],
            ])->assertForbidden();
        $this->assertDatabaseHas('media', ['id' => $document->getKey()]);
        Storage::disk('private')->assertExists($path);

        $this->actingAs(User::factory()->create())
            ->get(route('role.operating-expenses.supporting-document', [
                'roleSlug' => 'fund-manager',
                'operatingExpense' => $expense->getKey(),
                'media' => $document->getKey(),
            ]))
            ->assertForbidden();
    }

    public function test_expense_forms_and_review_page_show_current_fund_capacity(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);
        $this->ensureGeneralSupportIncome(100000);
        $fundManager = $this->userWithRole('fund-manager');
        $superAdmin = $this->userWithRole('super-admin');
        $draft = $this->expenseInStatus($fundManager, 150000, 'draft');
        $pending = $this->expenseInStatus($fundManager, 150000, 'pending');

        $this->actingAs($fundManager)
            ->get(route('role.operating-expenses.create', ['roleSlug' => 'fund-manager']))
            ->assertOk()
            ->assertSee('General Support Balance')
            ->assertSee('Available to Approve')
            ->assertSee('Remaining After This Expense')
            ->assertSee('save this expense as a draft');

        $this->get(route('role.operating-expenses.edit', [
            'roleSlug' => 'fund-manager',
            'operatingExpense' => $draft->getKey(),
        ]))->assertOk()->assertSee('Requested Expense');

        $this->actingAs($superAdmin)->get(route('role.operating-expenses.show', [
            'roleSlug' => 'super-admin',
            'operatingExpense' => $pending->getKey(),
        ]))->assertOk()
            ->assertSee('Current General Support approval capacity')
            ->assertSee('Remaining if Approved')
            ->assertSee('Insufficient General Support Funds');
    }

    public function test_rejected_expense_is_historical_and_duplicate_payment_is_blocked(): void
    {
        Storage::fake('private');
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);
        $this->ensureGeneralSupportIncome(1000000);

        $fundManager = $this->userWithRole('fund-manager');
        $superAdmin = $this->userWithRole('super-admin');
        $category = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-category'))
            ->where('key', 'utilities')
            ->firstOrFail();

        $expense = OperatingExpense::query()->create([
            'category_id' => $category->id,
            'status_id' => MasterDataItem::query()
                ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-status'))
                ->where('key', 'pending')
                ->value('id'),
            'title' => 'Electricity',
            'description' => 'Monthly electricity bill.',
            'amount' => '100000.00',
            'expense_date' => '2026-12-20',
            'payee_name' => 'Utility Provider',
            'created_by' => $fundManager->id,
            'submitted_by' => $fundManager->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('role.operating-expenses.review', [
                'roleSlug' => 'super-admin',
                'operatingExpense' => $expense->id,
            ]), [
                'decision' => 'rejected',
                'review_note' => 'Missing supporting document.',
            ])
            ->assertRedirect();
        $this->assertSame('rejected', $expense->fresh()->status?->key);
        $this->assertSame('1000000.00', app(GeneralSupportFundTotals::class)->currentBalances()['available_to_approve']);
        $this->assertDatabaseCount('operating_expense_payments', 0);

        $this->assertDatabaseCount('operating_expense_reviews', 1);
    }

    public function test_expense_creator_cannot_review_their_own_expense(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);

        $superAdmin = $this->userWithRole('super-admin');
        $superRole = $superAdmin->roles()->firstOrFail();
        $superRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'create operating expenses',
            'guard_name' => 'web',
        ]));

        $category = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-category'))
            ->where('key', 'office-supplies')
            ->firstOrFail();
        $pendingStatus = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-status'))
            ->where('key', 'pending')
            ->firstOrFail();

        $expense = OperatingExpense::query()->create([
            'category_id' => $category->id,
            'status_id' => $pendingStatus->id,
            'title' => 'Printer supplies',
            'description' => 'Paper and ink.',
            'amount' => '50000.00',
            'expense_date' => '2026-12-23',
            'payee_name' => 'Office Shop',
            'created_by' => $superAdmin->id,
            'submitted_by' => $superAdmin->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('role.operating-expenses.review', [
                'roleSlug' => 'super-admin',
                'operatingExpense' => $expense->id,
            ]), [
                'decision' => 'approved',
            ])
            ->assertForbidden();
        $this->assertSame('pending', $expense->fresh()->status?->key);
    }

    public function test_direct_payment_requires_valid_proof_and_cleans_proof_when_payment_transaction_fails(): void
    {
        Storage::fake('private');
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);
        $this->ensureGeneralSupportIncome(1000000);

        $fundManager = $this->userWithRole('fund-manager');
        $category = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-category'))
            ->where('key', 'office-supplies')
            ->firstOrFail();
        $approvedStatus = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-status'))
            ->where('key', 'approved')
            ->firstOrFail();
        $expense = OperatingExpense::query()->create([
            'category_id' => $category->id,
            'status_id' => $approvedStatus->id,
            'title' => 'Office supplies',
            'description' => 'Printer paper.',
            'amount' => '40000.00',
            'expense_date' => '2026-12-23',
            'payee_name' => 'Office Shop',
            'created_by' => $fundManager->id,
        ]);

        try {
            app(OperatingExpenses::class)->recordPayment($expense->id, $fundManager, [
                'amount' => 40000,
                'payment_method' => 'cash',
                'payment_date' => '2026-12-23',
            ]);
            $this->fail('Direct payment without proof should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment_proof', $exception->errors());
        }

        MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-status'))
            ->where('key', 'paid')
            ->delete();

        try {
            app(OperatingExpenses::class)->recordPayment($expense->id, $fundManager, [
                'amount' => 40000,
                'payment_method' => 'cash',
                'payment_date' => '2026-12-23',
                'payment_proof' => UploadedFile::fake()->image('payment-proof.png'),
            ]);
            $this->fail('Payment transaction should fail when the paid status is unavailable.');
        } catch (\Throwable) {
            // The transaction and stored proof should both roll back.
        }

        $this->assertDatabaseCount('operating_expense_payments', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_direct_payment_accepts_supported_pdf_and_image_proofs(): void
    {
        Storage::fake('private');
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);
        $this->ensureGeneralSupportIncome(1000000);

        $fundManager = $this->userWithRole('fund-manager');
        $category = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-category'))
            ->where('key', 'office-supplies')
            ->firstOrFail();

        $proofs = [
            UploadedFile::fake()->createWithContent(
                'receipt.pdf',
                "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF"
            ),
            UploadedFile::fake()->image('receipt.jpg'),
            UploadedFile::fake()->image('receipt.png'),
        ];

        foreach ($proofs as $index => $proof) {
            $expense = $this->approvedExpense(
                $fundManager,
                $category,
                'Supported proof '.$index
            );

            app(OperatingExpenses::class)->recordPayment($expense->id, $fundManager, [
                'amount' => 40000,
                'payment_method' => 'cash',
                'payment_date' => '2026-12-23',
                'payment_proof' => $proof,
            ]);

            $this->assertSame('paid', $expense->fresh()->status?->key);
            $this->assertNotNull($expense->payment);
            $this->assertSame(1, $expense->payment->media()->count());
        }

        $this->assertDatabaseCount('operating_expense_payments', 3);
    }

    public function test_direct_payment_rejects_spoofed_extension_unsupported_mime_and_invalid_file(): void
    {
        Storage::fake('private');
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);

        $fundManager = $this->userWithRole('fund-manager');
        $category = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-category'))
            ->where('key', 'office-supplies')
            ->firstOrFail();
        $expense = $this->approvedExpense(
            $fundManager,
            $category,
            'Rejected proof types'
        );

        $spoofedPath = tempnam(sys_get_temp_dir(), 'opex-proof-');
        file_put_contents($spoofedPath, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        ));

        $unsupportedPath = tempnam(sys_get_temp_dir(), 'opex-proof-');
        file_put_contents($unsupportedPath, '<!doctype html><html><body>not a supported proof</body></html>');

        $invalidProofs = [
            new UploadedFile($spoofedPath, 'spoofed.pdf', 'image/png', UPLOAD_ERR_OK, true),
            new UploadedFile($unsupportedPath, 'unsupported.png', 'image/png', UPLOAD_ERR_OK, true),
            new UploadedFile(
                '/tmp/invalid-operating-expense-proof.pdf',
                'invalid.pdf',
                'application/pdf',
                UPLOAD_ERR_INI_SIZE,
                true
            ),
        ];

        foreach ($invalidProofs as $proof) {
            try {
                app(OperatingExpenses::class)->recordPayment($expense->id, $fundManager, [
                    'amount' => 40000,
                    'payment_method' => 'cash',
                    'payment_date' => '2026-12-23',
                    'payment_proof' => $proof,
                ]);
                $this->fail('Invalid payment proof should be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('payment_proof', $exception->errors());
            }
        }

        @unlink($spoofedPath);
        @unlink($unsupportedPath);

        $this->assertDatabaseCount('operating_expense_payments', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_approved_cancellation_preserves_original_approval_and_records_cancellation(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);
        $this->ensureGeneralSupportIncome(1000000);

        $fundManager = $this->userWithRole('fund-manager');
        $superAdmin = $this->userWithRole('super-admin');
        $category = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-category'))
            ->where('key', 'transportation')
            ->firstOrFail();
        $pendingStatus = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-status'))
            ->where('key', 'pending')
            ->firstOrFail();

        $expense = OperatingExpense::query()->create([
            'category_id' => $category->id,
            'status_id' => $pendingStatus->id,
            'title' => 'Volunteer transport',
            'description' => 'Transport to distribution site.',
            'amount' => '60000.00',
            'expense_date' => '2026-12-23',
            'payee_name' => 'Volunteer',
            'created_by' => $fundManager->id,
            'submitted_by' => $fundManager->id,
            'submitted_at' => now(),
        ]);

        app(OperatingExpenses::class)->review(
            $expense->id,
            $superAdmin,
            'approved',
            str_repeat('A', 2000)
        );
        $this->assertSame('940000.00', app(GeneralSupportFundTotals::class)->currentBalances()['available_to_approve']);
        $approvalLog = ActivityLog::query()
            ->where('module', 'Operating Expense')
            ->where('action', 'Approved')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(str_repeat('A', 2000), data_get($approvalLog->properties, 'review_note'));
        $approved = $expense->fresh();
        $approvalReviewerId = $approved->reviewed_by;
        $approvalTimestamp = $approved->reviewed_at?->toISOString();

        $this->actingAs($fundManager)
            ->patch(route('role.operating-expenses.cancel', [
                'roleSlug' => 'fund-manager',
                'operatingExpense' => $expense->id,
            ]), [
                'cancel_note' => 'Payment is no longer needed.',
            ])
            ->assertRedirect();

        $cancelled = $expense->fresh();
        $this->assertSame('cancelled', $cancelled->status?->key);
        $this->assertSame('1000000.00', app(GeneralSupportFundTotals::class)->currentBalances()['available_to_approve']);
        $this->assertSame($approvalReviewerId, $cancelled->reviewed_by);
        $this->assertSame($approvalTimestamp, $cancelled->reviewed_at?->toISOString());

        $cancellation = $cancelled->reviews()
            ->where('decision', OperatingExpenseReview::DECISION_CANCELLED)
            ->firstOrFail();
        $this->assertSame($fundManager->id, $cancellation->reviewed_by);
        $this->assertSame('Payment is no longer needed.', $cancellation->review_note);
        $this->assertNotNull($cancellation->reviewed_at);
    }

    public function test_notification_url_is_authorized_and_role_scoped(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class, FoundationRbacSeeder::class]);

        $fundManager = $this->userWithRole('fund-manager');
        $superAdmin = $this->userWithRole('super-admin');
        $normalUser = $this->userWithRole('user');
        $category = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-category'))
            ->where('key', 'utilities')
            ->firstOrFail();

        $expense = OperatingExpense::query()->create([
            'category_id' => $category->id,
            'status_id' => MasterDataItem::query()
                ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-status'))
                ->where('key', 'pending')
                ->value('id'),
            'title' => 'Internet',
            'description' => 'Monthly internet.',
            'amount' => '30000.00',
            'expense_date' => '2026-12-23',
            'payee_name' => 'Provider',
            'created_by' => $fundManager->id,
            'submitted_by' => $fundManager->id,
            'submitted_at' => now(),
        ]);

        app(OperatingExpenses::class)->review($expense->id, $superAdmin, 'rejected', str_repeat('R', 2000));

        $notification = $fundManager->notifications()
            ->where('data->event', 'operating_expense.rejected')
            ->first();
        $this->assertNotNull($notification);
        $url = (string) data_get($notification->data, 'action_url');
        $this->assertSame(
            URL::signedRoute('operating-expense-notifications.action', [
                'recipient' => $fundManager->getKey(),
                'operatingExpense' => $expense->getKey(),
                'action' => 'view',
            ]),
            $url
        );

        $this->actingAs($normalUser)
            ->get($url)
            ->assertForbidden();
    }

    public function test_submission_does_not_notify_direct_only_expense_review_permission_holders(): void
    {
        [$expense, $fundManager, , $directReviewer] = $this->pendingExpenseNotificationFixture();

        $this->assertTrue($directReviewer->hasDirectPermission('review operating expenses'));
        $this->assertTrue(
            app(NotificationRecipientRepository::class)
                ->usersWithPermission('review operating expenses')
                ->contains($directReviewer)
        );
        $this->assertFalse($directReviewer->can('review operating expenses'));

        app(OperatingExpenses::class)->submit($expense->getKey(), $fundManager);

        $this->assertSame(
            0,
            $directReviewer->notifications()
                ->where('data->event', 'operating_expense.pending')
                ->count()
        );
    }

    public function test_submission_notifies_super_admin_with_accessible_review_action_url(): void
    {
        [$expense, $fundManager, $superAdmin] = $this->pendingExpenseNotificationFixture();

        app(OperatingExpenses::class)->submit($expense->getKey(), $fundManager);

        $notification = $superAdmin->notifications()
            ->where('data->event', 'operating_expense.pending')
            ->firstOrFail();
        $actionUrl = (string) data_get($notification->data, 'action_url');
        $superAdminRole = $superAdmin->roles()->firstOrFail();

        $this->assertSame(
            URL::signedRoute('operating-expense-notifications.action', [
                'recipient' => $superAdmin->getKey(),
                'operatingExpense' => $expense->getKey(),
                'action' => 'review',
            ]),
            $actionUrl
        );

        $this->actingAs($superAdmin)
            ->withSession(['active_role_id' => $superAdminRole->getKey()])
            ->get($actionUrl)
            ->assertRedirect(route('role.operating-expenses.show', [
                'roleSlug' => 'super-admin',
                'operatingExpense' => $expense->getKey(),
            ]));

        $this->withSession(['active_role_id' => $superAdminRole->getKey()])
            ->get(route('role.operating-expenses.show', [
                'roleSlug' => 'super-admin',
                'operatingExpense' => $expense->getKey(),
            ]))
            ->assertOk();

        app(OperatingExpenses::class)->review(
            $expense->getKey(),
            $superAdmin,
            'approved',
            'Reviewed before opening the notification.'
        );

        $this->withSession(['active_role_id' => $superAdminRole->getKey()])
            ->get($actionUrl)
            ->assertRedirect(route('role.operating-expenses.show', [
                'roleSlug' => 'super-admin',
                'operatingExpense' => $expense->getKey(),
            ]));
    }

    public function test_multi_role_reviewer_link_uses_only_the_currently_active_role(): void
    {
        [$expense, $fundManager, $superAdmin] = $this->pendingExpenseNotificationFixture();
        $fundManagerRole = $fundManager->roles()->firstOrFail();
        $superAdminRole = $superAdmin->roles()->firstOrFail();
        $superAdmin->assignRole($fundManagerRole);

        app(OperatingExpenses::class)->submit($expense->getKey(), $fundManager);

        $notification = $superAdmin->notifications()
            ->where('data->event', 'operating_expense.pending')
            ->firstOrFail();
        $actionUrl = (string) data_get($notification->data, 'action_url');

        $this->actingAs($superAdmin)
            ->withSession(['active_role_id' => $superAdminRole->getKey()])
            ->get($actionUrl)
            ->assertRedirect(route('role.operating-expenses.show', [
                'roleSlug' => 'super-admin',
                'operatingExpense' => $expense->getKey(),
            ]));

        $this->withSession(['active_role_id' => $fundManagerRole->getKey()])
            ->get($actionUrl)
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('active_role_id', $fundManagerRole->getKey());
    }

    public function test_notification_action_rejects_missing_invalid_and_non_reviewer_active_roles(): void
    {
        [$expense, $fundManager, $superAdmin] = $this->pendingExpenseNotificationFixture();
        $fundManagerRole = $fundManager->roles()->firstOrFail();
        $superAdminRole = $superAdmin->roles()->firstOrFail();
        $superAdmin->assignRole($fundManagerRole);
        app(OperatingExpenses::class)->submit($expense->getKey(), $fundManager);

        $actionUrl = (string) data_get(
            $superAdmin->notifications()->where('data->event', 'operating_expense.pending')->firstOrFail()->data,
            'action_url'
        );

        $this->actingAs($superAdmin)
            ->withSession([])
            ->get($actionUrl)
            ->assertRedirect(route('notifications.index'));

        $this->withSession(['active_role_id' => 999999])
            ->get($actionUrl)
            ->assertRedirect(route('notifications.index'));

        $this->withSession(['active_role_id' => $fundManagerRole->getKey()])
            ->get($actionUrl)
            ->assertRedirect(route('notifications.index'));

        $this->withSession(['active_role_id' => $superAdminRole->getKey()])
            ->get($actionUrl)
            ->assertRedirect(route('role.operating-expenses.show', [
                'roleSlug' => 'super-admin',
                'operatingExpense' => $expense->getKey(),
            ]));
    }

    public function test_multi_role_owner_notification_uses_active_fund_manager_role(): void
    {
        [$expense, $fundManager, $superAdmin] = $this->pendingExpenseNotificationFixture();
        $fundManagerRole = $fundManager->roles()->firstOrFail();
        $userRole = Role::query()->firstOrCreate([
            'name' => 'user',
            'guard_name' => 'web',
        ]);
        $fundManager->assignRole($userRole);

        app(OperatingExpenses::class)->submit($expense->getKey(), $fundManager);
        app(OperatingExpenses::class)->review(
            $expense->getKey(),
            $superAdmin,
            'approved',
            'Approved.'
        );

        $notification = $fundManager->notifications()
            ->where('data->event', 'operating_expense.approved')
            ->firstOrFail();
        $actionUrl = (string) data_get($notification->data, 'action_url');
        $showUrl = route('role.operating-expenses.show', [
            'roleSlug' => 'fund-manager',
            'operatingExpense' => $expense->getKey(),
        ]);

        $this->actingAs($fundManager)
            ->withSession(['active_role_id' => $fundManagerRole->getKey()])
            ->get($actionUrl)
            ->assertRedirect($showUrl);

        $this->get($showUrl)->assertOk();
    }

    public function test_notification_action_requires_a_valid_signature_and_recipient_ownership(): void
    {
        [$expense, $fundManager, $superAdmin] = $this->pendingExpenseNotificationFixture();

        app(OperatingExpenses::class)->submit($expense->getKey(), $fundManager);

        $actionUrl = (string) data_get(
            $superAdmin->notifications()
                ->where('data->event', 'operating_expense.pending')
                ->firstOrFail()
                ->data,
            'action_url'
        );
        $unsignedUrl = strtok($actionUrl, '?');
        $otherUser = User::factory()->create();

        $this->actingAs($superAdmin)
            ->get($unsignedUrl)
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->get($actionUrl)
            ->assertForbidden();
    }

    /**
     * @return array{OperatingExpense, User, User, User}
     */
    private function pendingExpenseNotificationFixture(): array
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);
        $this->ensureGeneralSupportIncome(1000000);

        $viewPermission = Permission::query()->firstOrCreate([
            'name' => 'view operating expenses',
            'guard_name' => 'web',
        ]);
        $createPermission = Permission::query()->firstOrCreate([
            'name' => 'create operating expenses',
            'guard_name' => 'web',
        ]);
        $reviewPermission = Permission::query()->firstOrCreate([
            'name' => 'review operating expenses',
            'guard_name' => 'web',
        ]);

        $superAdminRole = Role::query()->firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $superAdminRole->givePermissionTo([$viewPermission, $reviewPermission]);

        $fundManagerRole = Role::query()->firstOrCreate([
            'name' => 'fund-manager',
            'guard_name' => 'web',
        ]);
        $fundManagerRole->givePermissionTo([$viewPermission, $createPermission]);

        $userRole = Role::query()->firstOrCreate([
            'name' => 'user',
            'guard_name' => 'web',
        ]);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole($superAdminRole);

        $fundManager = User::factory()->create();
        $fundManager->assignRole($fundManagerRole);

        $directReviewer = User::factory()->create();
        $directReviewer->assignRole($userRole);
        $directReviewer->givePermissionTo($reviewPermission);

        $expense = OperatingExpense::query()->create([
            'category_id' => MasterDataItem::query()
                ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-category'))
                ->where('key', 'hosting-domain')
                ->value('id'),
            'status_id' => MasterDataItem::query()
                ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-status'))
                ->where('key', 'draft')
                ->value('id'),
            'title' => 'Review notification test',
            'description' => 'Expense submitted for reviewer notification.',
            'amount' => '10000.00',
            'expense_date' => '2026-12-23',
            'payee_name' => 'Example Provider',
            'created_by' => $fundManager->getKey(),
        ]);

        return [$expense, $fundManager, $superAdmin, $directReviewer];
    }

    private function approvedExpense(
        User $fundManager,
        MasterDataItem $category,
        string $title
    ): OperatingExpense {
        $this->ensureGeneralSupportIncome(1000000);
        $approvedStatus = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-status'))
            ->where('key', 'approved')
            ->firstOrFail();

        return OperatingExpense::query()->create([
            'category_id' => $category->id,
            'status_id' => $approvedStatus->id,
            'title' => $title,
            'description' => 'Payment proof validation expense.',
            'amount' => '40000.00',
            'expense_date' => '2026-12-23',
            'payee_name' => 'Office Shop',
            'created_by' => $fundManager->id,
        ]);
    }

    private function expenseInStatus(User $creator, int $amount, string $status): OperatingExpense
    {
        $category = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-category'))
            ->where('key', 'utilities')
            ->firstOrFail();
        $statusItem = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'operating-expense-status'))
            ->where('key', $status)
            ->firstOrFail();

        return OperatingExpense::query()->create([
            'category_id' => $category->getKey(),
            'status_id' => $statusItem->getKey(),
            'title' => ucfirst($status).' test expense',
            'description' => 'Financial protection test expense.',
            'amount' => number_format($amount, 2, '.', ''),
            'expense_date' => today(),
            'payee_name' => 'Test payee',
            'created_by' => $creator->getKey(),
            'submitted_by' => $status === 'pending' ? $creator->getKey() : null,
            'submitted_at' => $status === 'pending' ? now() : null,
        ]);
    }

    private function ensureGeneralSupportIncome(int $amount): void
    {
        $activeCategory = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'category-status'))
            ->where('key', 'active')
            ->firstOrFail();
        $activeProject = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'project-status'))
            ->where('key', 'active')
            ->firstOrFail();
        $receivedPayment = MasterDataItem::query()
            ->whereHas('category', static fn ($query) => $query->where('key', 'payment-status'))
            ->where('key', 'received')
            ->firstOrFail();

        $owner = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'General Support Fixture '.uniqid(),
            'description' => 'General Support balance test fixture.',
            'created_by' => $owner->getKey(),
            'status_id' => $activeCategory->getKey(),
        ]);
        $project = Project::query()->create([
            'category_id' => $category->getKey(),
            'project_code' => 'GS-'.uniqid(),
            'name' => 'General Support Fixture Project',
            'description' => 'General Support balance test fixture.',
            'target_fund_amount' => '1000000.00',
            'status_id' => $activeProject->getKey(),
            'created_by' => $owner->getKey(),
        ]);

        if (! Donation::query()->whereKey(1)->exists()) {
            Donation::query()->forceCreate([
                'id' => 1,
                'user_id' => $owner->getKey(),
                'project_id' => $project->getKey(),
                'amount' => '1.00',
                'status_id' => $receivedPayment->getKey(),
                'donated_at' => now(),
            ]);
        }

        $donation = Donation::query()->create([
            'user_id' => $owner->getKey(),
            'project_id' => $project->getKey(),
            'amount' => number_format($amount, 2, '.', ''),
            'status_id' => $receivedPayment->getKey(),
            'donated_at' => now(),
        ]);
        $payment = DonationPayment::query()->create([
            'donation_id' => $donation->getKey(),
            'amount' => number_format($amount, 2, '.', ''),
            'method' => DonationPayment::METHOD_CASH,
            'status_id' => $receivedPayment->getKey(),
            'verified_at' => now(),
        ]);
        $allocation = app(DonationAllocationCalculator::class)->calculate(
            number_format($amount, 2, '.', ''),
            100
        );

        DB::table('donation_payments')->where('id', $payment->getKey())->update([
            'general_support_percentage' => 100,
            'general_support_amount' => $allocation['general_support_amount'],
            'project_fund_amount' => $allocation['project_fund_amount'],
        ]);
    }

    private function userWithRole(string $roleName): User
    {
        $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->firstOrFail();
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
