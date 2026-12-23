<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $permissionTable = config('permission.table_names.permissions', 'permissions');
            $roleTable = config('permission.table_names.roles', 'roles');
            $rolePermissionTable = config('permission.table_names.role_has_permissions', 'role_has_permissions');

            $permissionId = DB::table($permissionTable)
                ->where('name', 'view donations')
                ->where('guard_name', 'web')
                ->value('id');
            $assistanceAdminRoleId = DB::table($roleTable)
                ->where('name', 'assistance-admin')
                ->where('guard_name', 'web')
                ->value('id');

            if ($permissionId !== null && $assistanceAdminRoleId !== null) {
                DB::table($rolePermissionTable)
                    ->where('permission_id', $permissionId)
                    ->where('role_id', $assistanceAdminRoleId)
                    ->delete();
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Assistance Admin donation access cannot be safely restored to its prior state.'
        );
    }
};
