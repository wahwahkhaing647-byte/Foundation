<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donation_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('donation_id')->unique()->constrained()->restrictOnDelete();
            $table->string('method', 32);
            $table->string('transaction_reference')->nullable();
            $table->string('status', 32);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['method', 'status']);
        });

        $categoryId = DB::table('master_data_categories')
            ->where('key', 'payment-status')
            ->value('id');

        if ($categoryId) {
            $timestamp = now();

            DB::table('master_data_items')->updateOrInsert(
                ['master_data_category_id' => $categoryId, 'key' => 'received'],
                [
                    'value' => 'Received',
                    'label' => 'Received',
                    'sort_order' => 4,
                    'is_active' => true,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_payments');
    }
};
