<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $categoryId = DB::table('master_data_categories')
            ->where('key', 'project-status')
            ->value('id');

        if ($categoryId === null) {
            return;
        }

        $inactiveStatusId = DB::table('master_data_items')
            ->where('master_data_category_id', $categoryId)
            ->where('key', 'inactive')
            ->value('id');

        if ($inactiveStatusId === null) {
            return;
        }

        $obsoleteStatusIds = DB::table('master_data_items')
            ->where('master_data_category_id', $categoryId)
            ->whereNotIn('key', ['active', 'inactive'])
            ->pluck('id');

        if ($obsoleteStatusIds->isEmpty()) {
            return;
        }

        DB::table('projects')
            ->whereIn('status_id', $obsoleteStatusIds)
            ->update(['status_id' => $inactiveStatusId]);

        DB::table('master_data_items')
            ->whereIn('id', $obsoleteStatusIds)
            ->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Historical statuses remain inactive; projects retain their migrated availability state.
    }
};
