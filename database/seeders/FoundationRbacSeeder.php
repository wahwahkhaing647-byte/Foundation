<?php
namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class FoundationRbacSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function () {
            /*
             * 1. Rename existing roles.
             * Keep existing role IDs and pivot relationships.
             */
            $roleNames = [
                1 => 'super-admin',
                2 => 'assistance-admin',
                3 => 'fund-manager',
                4 => 'user',
            ];

            foreach ($roleNames as $id => $name) {
                Role::query()->findOrFail($id)->update([
                    'name'       => $name,
                    'guard_name' => 'web',
                ]);
            }

            /*
             * 2. Create required permissions.
             */
            $permissionNames = [
                'manage users',
                'manage roles',
                'manage permissions',
                'manage system permissions',
                'manage master data',

                'view categories',
                'manage categories',

                'view projects',
                'manage projects',

                'view assistance applications',
                'review assistance applications',
                'submit assistance applications',

                'view donations',
                'manage donations',
                'view own donations',
                'donate',

                'view payments',
                'verify payments',
                'view own payments',

                'view funds',
                'manage funds',

                'view disbursements',
                'manage disbursements',

                'view fund transactions',
                'manage fund transactions',

                'manage own profile',
                'review role applications',
            ];

            $permissions = [];

            foreach ($permissionNames as $name) {
                $permissions[$name] = Permission::query()->firstOrCreate([
                    'name'       => $name,
                    'guard_name' => 'web',
                ]);
            }

            /*
             * 3. Define exact role-permission assignments.
             */
            $rolePermissions = [
                'super-admin'      => [
                    'manage users',
                    'manage roles',
                    'manage permissions',
                    'manage system permissions',
                    'manage master data',

                    'manage categories',
                    'view categories',

                    'manage projects',
                    'view projects',

                    'view assistance applications',
                    'review assistance applications',

                    'view donations',

                    'view payments',

                    'view funds',

                    'review role applications',
                ],

                'assistance-admin' => [
                    'manage master data',

                    'view categories',
                    'manage categories',

                    'view projects',
                    'manage projects',

                    'view assistance applications',
                    'review assistance applications',

                    'view donations',
                ],

                'fund-manager'     => [
                    'view categories',
                    'view projects',

                    'view donations',
                    'manage donations',

                    'view payments',
                    'verify payments',

                    'view funds',
                    'manage funds',

                    'view disbursements',
                    'manage disbursements',

                    'view fund transactions',
                    'manage fund transactions',
                ],

                'user'             => [
                    'view projects',

                    'submit assistance applications',

                    'view own donations',
                    'donate',

                    'view own payments',

                    'manage own profile',
                ],
            ];

            foreach ($rolePermissions as $roleName => $permissionNames) {
                $role = Role::query()
                    ->where('name', $roleName)
                    ->where('guard_name', 'web')
                    ->firstOrFail();

                $role->syncPermissions(
                    collect($permissionNames)->map(
                        fn(string $name) => $permissions[$name]
                    )
                );
            }

            /*
             * 4. Assign the agreed sample accounts.
             */
            $accounts = [
                'admin.rbac1331@gmail.com'       => 'super-admin',
                'users.rbac1331@gmail.com'       => 'assistance-admin',
                'roles.rbac1331@gmail.com'       => 'fund-manager',
                'permissions.rbac1331@gmail.com' => 'user',
                'member.rbac1331@gmail.com'      => 'user',
            ];

            foreach ($accounts as $email => $roleName) {
                $user = User::query()
                    ->where('email', $email)
                    ->firstOrFail();

                $user->syncRoles([$roleName]);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
