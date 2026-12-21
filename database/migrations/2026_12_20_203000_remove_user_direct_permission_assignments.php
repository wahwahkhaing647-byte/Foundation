<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $table = config('permission.table_names.model_has_permissions', 'model_has_permissions');

        if (Schema::hasTable($table)) {
            DB::table($table)
                ->where('model_type', User::class)
                ->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        throw new RuntimeException(
            'User-level direct permission assignments cannot be safely restored.'
        );
    }
};
