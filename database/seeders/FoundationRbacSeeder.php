<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

class FoundationRbacSeeder extends Seeder
{
    private const OPERATING_EXPENSE_PERMISSIONS = [
        'view operating expenses',
        'create operating expenses',
        'edit operating expenses',
        'review operating expenses',
        'record operating expense payments',
        'view operating expense reports',
    ];

    private const OPERATING_EXPENSE_ROLE_PERMISSIONS = [
        'super-admin' => [
            'view operating expenses',
            'review operating expenses',
            'view operating expense reports',
        ],
        'fund-manager' => [
            'view operating expenses',
            'create operating expenses',
            'edit operating expenses',
            'record operating expense payments',
            'view operating expense reports',
        ],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $defaultRoleName = config('foundation.roles.default', 'user');

        DB::transaction(function () use ($defaultRoleName) {
            /*
             * 1. Rename existing roles.
             * Keep existing role IDs and pivot relationships.
             */
            $roleNames = [
                1 => 'super-admin',
                2 => 'assistant-admin',
                3 => 'fund-manager',
                4 => $defaultRoleName,
            ];

            $roles = [];

            foreach ($roleNames as $id => $name) {
                $role = Role::query()->where('name', $name)->first();

                if (! $role) {
                    $role = Role::query()->find($id);

                    if ($role) {
                        $role->update([
                            'name' => $name,
                            'guard_name' => 'web',
                        ]);
                    } else {
                        $role = Role::query()->create([
                            'name' => $name,
                            'guard_name' => 'web',
                        ]);
                    }
                } elseif ($role->guard_name !== 'web') {
                    $role->update(['guard_name' => 'web']);
                }

                $roles[$name] = $role;
            }

            /*
             * 2. Create required permissions.
             */
            $permissionNames = [
                'manage users',
                'manage roles',
                'manage permissions',
                'manage system permissions',
                'view activity logs',
                'manage master data',

                'view categories',
                'manage categories',

                'view projects',
                'manage projects',

                'view assistance applications',
                'view own assistance applications',
                'review assistance applications',
                'submit assistance applications',

                'view donations',
                // 'manage donations',
                'view own donations',
                'donate',

                'view payments',
                'verify payments',
                'view own payments',

                'view funds',
                'view financial reports',
                'view project reports',
                'view donation reports',
                'view assistance reports',
                'manage funds',

                'view disbursements',
                'manage disbursements',

                'view fund transactions',
                'manage fund transactions',
                'view operating expenses',
                'create operating expenses',
                'edit operating expenses',
                'review operating expenses',
                'record operating expense payments',
                'view operating expense reports',

                'manage own profile',
                'review role applications',
                'view contact messages',
                'manage contact messages',
            ];

            $permissions = [];

            foreach ($permissionNames as $name) {
                $permissions[$name] = Permission::query()->firstOrCreate([
                    'name' => $name,
                    'guard_name' => 'web',
                ]);
            }

            /*
             * 3. Define exact role-permission assignments.
             */
            $rolePermissions = [
                'super-admin' => [
                    'manage users',
                    'manage roles',
                    'manage permissions',
                    'manage system permissions',
                    'view activity logs',
                    'manage master data',

                    'manage categories',
                    'view categories',

                    'manage projects',
                    'view projects',

                    'view assistance applications',
                    'view own assistance applications',
                    'review assistance applications',

                    'view donations',
                    // 'manage donations',

                    'view payments',
                    'verify payments',
                    'manage disbursements',

                    'view funds',
                    'view financial reports',
                    'view project reports',
                    'view donation reports',
                    'view assistance reports',
                    'view operating expenses',
                    'review operating expenses',
                    'view operating expense reports',

                    'review role applications',
                    'view contact messages',
                    'manage contact messages',
                ],

                'assistant-admin' => [
                    'manage master data',

                    'view categories',
                    'manage categories',

                    'view projects',
                    'manage projects',
                    'manage own profile',
                    'view donations',
                    'view project reports',

                    'view assistance applications',
                    'review assistance applications',
                    'view assistance reports',
                ],

                'fund-manager' => [
                    'view categories',
                    'view projects',

                    'view donations',
                    // 'manage donations',
                    'view assistance applications',

                    'manage disbursements',

                    'view payments',
                    'verify payments',

                    'view funds',
                    'view financial reports',
                    'view donation reports',
                    'manage own profile',
                    'view operating expenses',
                    'create operating expenses',
                    'edit operating expenses',
                    'record operating expense payments',
                    'view operating expense reports',

                ],

                $defaultRoleName => [
                    'view projects',

                    'submit assistance applications',
                    'view own assistance applications',

                    'view own donations',
                    'donate',

                    'view own payments',

                    'manage own profile',
                ],
            ];

            foreach ($rolePermissions as $roleName => $permissionNames) {
                $roles[$roleName]->givePermissionTo(
                    collect($permissionNames)
                        ->map(fn (string $name) => $permissions[$name])
                        ->all()
                );
            }

            DB::table('role_has_permissions')
                ->where('permission_id', $permissions['manage disbursements']->getKey())
                ->whereNotIn('role_id', [
                    $roles['super-admin']->getKey(),
                    $roles['fund-manager']->getKey(),
                ])
                ->delete();

            $memberPermissionNames = [
                'donate',
                'view own donations',
                'submit assistance applications',
                'view own assistance applications',
                'view own payments',
            ];

            $staffRoleIds = collect([
                $roles['fund-manager']->getKey(),
                $roles['assistant-admin']->getKey(),
            ]);
            $memberPermissionIds = collect($memberPermissionNames)
                ->map(fn (string $name): int => (int) $permissions[$name]->getKey());
            $staffUserIds = DB::table('model_has_roles')
                ->where('model_type', User::class)
                ->whereIn('role_id', $staffRoleIds)
                ->distinct()
                ->pluck('model_id');

            DB::table('role_has_permissions')
                ->whereIn('role_id', $staffRoleIds)
                ->whereIn('permission_id', $memberPermissionIds)
                ->delete();

            if ($staffUserIds->isNotEmpty()) {
                DB::table('model_has_permissions')
                    ->where('model_type', User::class)
                    ->whereIn('model_id', $staffUserIds)
                    ->whereIn('permission_id', $memberPermissionIds)
                    ->delete();
            }

            /*
             * 4. Assign the agreed sample accounts.
             */
            $accounts = [
                ['admin.rbac1331@gmail.com', 'Local', 'Administrator', 'super-admin'],
                ['users.rbac1331@gmail.com', 'User', 'Administrator', 'assistant-admin'],
                ['roles.rbac1331@gmail.com', 'Role', 'Administrator', 'fund-manager'],
                ['permissions.rbac1331@gmail.com', 'Permissions', 'Administrator', $defaultRoleName],
                ['member.rbac1331@gmail.com', 'Sample', 'Member', $defaultRoleName],
            ];

            foreach ($accounts as [$email, $firstName, $lastName, $roleName]) {
                $user = User::query()->firstOrCreate(
                    ['email' => $email],
                    [
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'password' => Hash::make(LocalRbacSeeder::PASSWORD),
                    ]
                );

                if ($user->email_verified_at === null) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }

                if (! $user->roles()->exists()) {
                    $user->assignRole($roles[$roleName]);
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function seedOperatingExpensePermissionsOnly(): bool
    {
        if (! app()->environment(['local', 'testing'])) {
            return false;
        }

        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->forgetCachedPermissions();

        try {
            DB::transaction(function (): void {
                $roles = Role::query()
                    ->where('guard_name', 'web')
                    ->whereIn('name', array_keys(self::OPERATING_EXPENSE_ROLE_PERMISSIONS))
                    ->get()
                    ->keyBy('name');

                foreach (array_keys(self::OPERATING_EXPENSE_ROLE_PERMISSIONS) as $roleName) {
                    if (! $roles->has($roleName)) {
                        throw new RuntimeException(
                            "Required role [{$roleName}] with the web guard does not exist."
                        );
                    }
                }

                $permissions = collect(self::OPERATING_EXPENSE_PERMISSIONS)
                    ->mapWithKeys(fn (string $name): array => [
                        $name => Permission::query()->firstOrCreate([
                            'name' => $name,
                            'guard_name' => 'web',
                        ]),
                    ]);

                foreach (self::OPERATING_EXPENSE_ROLE_PERMISSIONS as $roleName => $permissionNames) {
                    $roles->get($roleName)->givePermissionTo(
                        collect($permissionNames)
                            ->map(fn (string $name) => $permissions->get($name))
                            ->all()
                    );
                }
            });
        } finally {
            $permissionRegistrar->forgetCachedPermissions();
        }

        return true;
    }
}
