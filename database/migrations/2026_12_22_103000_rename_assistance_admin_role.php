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
            $assistantRole = DB::table($roleTable)
                ->where('name', 'assistant-admin')
                ->where('guard_name', 'web')
                ->first(['id']);
            $assistanceRole = DB::table($roleTable)
                ->where('name', 'assistance-admin')
                ->where('guard_name', 'web')
                ->first(['id']);

            if ($assistantRole !== null && $assistanceRole !== null) {
                throw new RuntimeException(
                    'Both Assistant Admin role names exist; resolve the duplicate role before renaming.'
                );
            }

            if ($assistanceRole !== null) {
                DB::table($roleTable)
                    ->where('id', $assistanceRole->id)
                    ->update([
                        'name' => 'assistant-admin',
                        'updated_at' => now(),
                    ]);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Assistant Admin role assignments cannot be safely renamed back.'
        );
    }
};
