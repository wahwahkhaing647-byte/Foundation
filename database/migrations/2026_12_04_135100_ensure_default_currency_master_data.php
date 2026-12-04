<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $categoryId = DB::table('master_data_categories')
            ->where('key', 'currency')
            ->value('id');

        if (! $categoryId) {
            $categoryId = DB::table('master_data_categories')->insertGetId([
                'key' => 'currency',
                'name' => 'Currency',
                'description' => 'Currencies used when displaying project and assistance amounts.',
                'sort_order' => 9,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $currencyExists = DB::table('master_data_items')
            ->where('master_data_category_id', $categoryId)
            ->where('key', 'mmk')
            ->exists();

        if (! $currencyExists) {
            DB::table('master_data_items')->insert([
                'master_data_category_id' => $categoryId,
                'key' => 'mmk',
                'value' => 'MMK',
                'label' => 'Myanmar Kyat',
                'description' => null,
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
