<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('role_request_applications as applications')
            ->join('roles', 'roles.id', '=', 'applications.requested_role_id')
            ->join('master_data_items as statuses', 'statuses.id', '=', 'applications.status_id')
            ->join('master_data_categories as categories', 'categories.id', '=', 'statuses.master_data_category_id')
            ->where('roles.name', 'fund-manager')
            ->where('roles.guard_name', 'web')
            ->where('statuses.key', 'approved')
            ->where('categories.key', 'status')
            ->select('roles.id as role_id', 'applications.user_id as model_id')
            ->distinct()
            ->get()
            ->chunk(500)
            ->each(fn ($assignments) => DB::table('model_has_roles')->insertOrIgnore(
                $assignments->map(fn (object $assignment): array => [
                    'role_id' => $assignment->role_id,
                    'model_type' => User::class,
                    'model_id' => $assignment->model_id,
                ])->all()
            ));
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Approved Fund Manager role assignments cannot be safely reversed.'
        );
    }
};
