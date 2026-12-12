<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $categoryId = DB::table('master_data_categories')
            ->where('key', 'payment-status')
            ->value('id');

        if ($categoryId === null) {
            return;
        }

        foreach ([
            'submitted' => 'Awaiting admin review',
            'awaiting_collection' => 'Awaiting cash collection',
        ] as $key => $label) {
            $exists = DB::table('master_data_items')
                ->where('master_data_category_id', $categoryId)
                ->where('key', $key)
                ->exists();

            if ($exists) {
                continue;
            }

            $now = now();
            $sortOrder = (int) DB::table('master_data_items')
                ->where('master_data_category_id', $categoryId)
                ->max('sort_order') + 1;

            DB::table('master_data_items')->insert([
                'master_data_category_id' => $categoryId,
                'key' => $key,
                'value' => $label,
                'label' => $label,
                'sort_order' => $sortOrder,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Keep shared reference data intact if donations or other records use it.
    }
};
