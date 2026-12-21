<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $defaultRoleId = DB::table('roles')
            ->where('guard_name', 'web')
            ->where('name', config('foundation.roles.default', 'user'))
            ->value('id');

        if ($defaultRoleId === null) {
            return;
        }

        DB::table('role_request_applications as applications')
            ->join('roles as requested_roles', 'requested_roles.id', '=', 'applications.requested_role_id')
            ->join('master_data_items as statuses', 'statuses.id', '=', 'applications.status_id')
            ->join('master_data_categories as categories', 'categories.id', '=', 'statuses.master_data_category_id')
            ->where('requested_roles.guard_name', 'web')
            ->where('applications.requested_role_id', '<>', $defaultRoleId)
            ->where('statuses.key', 'approved')
            ->where('categories.key', 'status')
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('model_has_roles')
                    ->whereColumn('model_has_roles.model_id', 'applications.user_id')
                    ->where('model_has_roles.model_type', User::class)
                    ->whereColumn('model_has_roles.role_id', 'applications.requested_role_id');
            })
            ->select('applications.user_id')
            ->distinct()
            ->orderBy('applications.user_id')
            ->chunk(500, function ($applicants) use ($defaultRoleId): void {
                DB::table('model_has_roles')
                    ->where('role_id', $defaultRoleId)
                    ->where('model_type', User::class)
                    ->whereIn('model_id', $applicants->pluck('user_id'))
                    ->delete();
            });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Removed default role assignments cannot be safely restored.'
        );
    }
};
