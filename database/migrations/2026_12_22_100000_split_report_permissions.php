<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $permissionTable = config('permission.table_names.permissions', 'permissions');
            $roleTable = config('permission.table_names.roles', 'roles');
            $rolePermissionTable = config('permission.table_names.role_has_permissions', 'role_has_permissions');
            $modelPermissionTable = config(
                'permission.table_names.model_has_permissions',
                'model_has_permissions'
            );
            $permissionPivotKey = config('permission.column_names.permission_pivot_key') ?: 'permission_id';
            $rolePivotKey = config('permission.column_names.role_pivot_key') ?: 'role_id';

            $permissionIds = [];

            foreach (['view financial reports', 'view project reports'] as $permissionName) {
                DB::table($permissionTable)->insertOrIgnore([
                    'name' => $permissionName,
                    'guard_name' => 'web',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $permissionIds[$permissionName] = DB::table($permissionTable)
                    ->where('name', $permissionName)
                    ->where('guard_name', 'web')
                    ->value('id');
            }

            $roleIds = [];
            foreach (['super-admin', 'fund-manager', 'assistant-admin'] as $roleName) {
                $roleIds[$roleName] = DB::table($roleTable)
                    ->where('name', $roleName)
                    ->where('guard_name', 'web')
                    ->value('id');
            }

            $roleIds['assistant-admin'] ??= DB::table($roleTable)
                ->where('name', 'assistance-admin')
                ->where('guard_name', 'web')
                ->value('id');

            $assignments = [
                'super-admin' => ['view financial reports', 'view project reports'],
                'fund-manager' => ['view financial reports'],
                'assistant-admin' => ['view project reports'],
            ];

            foreach ($assignments as $roleName => $permissionNames) {
                $roleId = $roleIds[$roleName];

                if ($roleId === null) {
                    continue;
                }

                foreach ($permissionNames as $permissionName) {
                    DB::table($rolePermissionTable)->insertOrIgnore([
                        $permissionPivotKey => $permissionIds[$permissionName],
                        $rolePivotKey => $roleId,
                    ]);
                }
            }

            $legacyPermissionId = DB::table($permissionTable)
                ->where('name', 'view reports')
                ->where('guard_name', 'web')
                ->value('id');

            if ($legacyPermissionId !== null) {
                DB::table($rolePermissionTable)
                    ->where($permissionPivotKey, $legacyPermissionId)
                    ->delete();

                if (Schema::hasTable($modelPermissionTable)) {
                    DB::table($modelPermissionTable)
                        ->where($permissionPivotKey, $legacyPermissionId)
                        ->delete();
                }

                DB::table($permissionTable)
                    ->where('id', $legacyPermissionId)
                    ->delete();
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Report permission assignments cannot be safely restored to their prior state.'
        );
    }
};
