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

        $activeStatusId = DB::table('master_data_items')
            ->where('master_data_category_id', $categoryId)
            ->where('key', 'active')
            ->value('id');

        $approvedStatusId = DB::table('master_data_items')
            ->where('master_data_category_id', $categoryId)
            ->where('key', 'approved')
            ->value('id');

        if ($approvedStatusId !== null && $activeStatusId !== null) {
            DB::table('projects')
                ->where('status_id', $approvedStatusId)
                ->update(['status_id' => $activeStatusId]);
        }

        if ($approvedStatusId !== null) {
            DB::table('master_data_items')
                ->where('id', $approvedStatusId)
                ->delete();
        }
    }

    public function down(): void
    {
        $categoryId = DB::table('master_data_categories')
            ->where('key', 'project-status')
            ->value('id');

        if ($categoryId === null) {
            return;
        }

        DB::table('master_data_items')
            ->where('master_data_category_id', $categoryId)
            ->where('key', 'approved')
            ->update([
                'is_active' => true,
                'updated_at' => now(),
            ]);
    }
};
