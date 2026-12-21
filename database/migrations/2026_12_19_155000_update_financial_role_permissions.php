<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $manageDisbursementsId = DB::table('permissions')
                ->where('name', 'manage disbursements')
                ->where('guard_name', 'web')
                ->value('id');

            if ($manageDisbursementsId === null) {
                $manageDisbursementsId = DB::table('permissions')->insertGetId([
                    'name' => 'manage disbursements',
                    'guard_name' => 'web',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $superAdminRoleId = DB::table('roles')
                ->where('name', 'super-admin')
                ->where('guard_name', 'web')
                ->value('id');
            $fundManagerRoleId = DB::table('roles')
                ->where('name', 'fund-manager')
                ->where('guard_name', 'web')
                ->value('id');
            $assistanceAdminRoleId = DB::table('roles')
                ->where('name', 'assistance-admin')
                ->where('guard_name', 'web')
                ->value('id');
            $defaultRoleId = DB::table('roles')
                ->where('name', config('foundation.roles.default', 'user'))
                ->where('guard_name', 'web')
                ->value('id');

            $rolesAllowedToDisburse = collect([
                $superAdminRoleId,
                $fundManagerRoleId,
            ])->filter()->values();
            $rolePermissions = DB::table('role_has_permissions')
                ->where('permission_id', $manageDisbursementsId);

            if ($rolesAllowedToDisburse->isNotEmpty()) {
                $rolePermissions->whereNotIn('role_id', $rolesAllowedToDisburse);
            }

            $rolePermissions->delete();

            foreach ([$superAdminRoleId, $fundManagerRoleId] as $roleId) {
                if ($roleId !== null) {
                    DB::table('role_has_permissions')->insertOrIgnore([
                        'permission_id' => $manageDisbursementsId,
                        'role_id' => $roleId,
                    ]);
                }
            }

            if (DB::table('model_has_permissions')->exists()) {
                DB::table('model_has_permissions')
                    ->where('permission_id', $manageDisbursementsId)
                    ->where('model_type', User::class)
                    ->delete();
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Financial role permission assignments cannot be safely restored to their prior state.'
        );
    }
};
