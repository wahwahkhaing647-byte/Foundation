<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $roleTable = config('permission.table_names.roles', 'roles');
            $permissionTable = config('permission.table_names.permissions', 'permissions');
            $rolePermissionTable = config('permission.table_names.role_has_permissions', 'role_has_permissions');
            $rolePivotKey = config('permission.column_names.role_pivot_key') ?: 'role_id';
            $permissionPivotKey = config('permission.column_names.permission_pivot_key') ?: 'permission_id';

            $roles = DB::table($roleTable)
                ->where('name', 'assistant-admin')
                ->where('guard_name', 'web')
                ->pluck('id');

            if ($roles->count() > 1) {
                throw new RuntimeException(
                    'Multiple Assistant Admin roles exist; resolve the duplicate roles before granting donation access.'
                );
            }

            $roleId = $roles->first();
            $permissionId = DB::table($permissionTable)
                ->where('name', 'view donations')
                ->where('guard_name', 'web')
                ->value('id');

            if ($roleId !== null && $permissionId !== null) {
                DB::table($rolePermissionTable)->insertOrIgnore([
                    $rolePivotKey => $roleId,
                    $permissionPivotKey => $permissionId,
                ]);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Assistant Admin donation access cannot be safely removed because it may have existed before this migration.'
        );
    }
};
