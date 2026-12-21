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
            $roleTable = config('permission.table_names.roles', 'roles');
            $permissionTable = config('permission.table_names.permissions', 'permissions');
            $rolePermissionTable = config('permission.table_names.role_has_permissions', 'role_has_permissions');
            $modelRoleTable = config('permission.table_names.model_has_roles', 'model_has_roles');
            $modelPermissionTable = config('permission.table_names.model_has_permissions', 'model_has_permissions');

            $staffRoleIds = DB::table($roleTable)
                ->where('guard_name', 'web')
                ->whereIn('name', ['fund-manager', 'assistance-admin'])
                ->pluck('id');

            $memberPermissionIds = DB::table($permissionTable)
                ->where('guard_name', 'web')
                ->whereIn('name', [
                    'donate',
                    'view own donations',
                    'submit assistance applications',
                    'view own assistance applications',
                    'view own payments',
                ])
                ->pluck('id');

            if ($staffRoleIds->isNotEmpty() && $memberPermissionIds->isNotEmpty()) {
                DB::table($rolePermissionTable)
                    ->whereIn('role_id', $staffRoleIds)
                    ->whereIn('permission_id', $memberPermissionIds)
                    ->delete();

                $staffUserIds = DB::table($modelRoleTable)
                    ->where('model_type', User::class)
                    ->whereIn('role_id', $staffRoleIds)
                    ->distinct()
                    ->pluck(config('permission.column_names.model_morph_key', 'model_id'));

                if ($staffUserIds->isNotEmpty()) {
                    DB::table($modelPermissionTable)
                        ->where('model_type', User::class)
                        ->whereIn(
                            config('permission.column_names.model_morph_key', 'model_id'),
                            $staffUserIds
                        )
                        ->whereIn('permission_id', $memberPermissionIds)
                        ->delete();
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Staff member-permission cleanup cannot be safely restored.'
        );
    }
};
