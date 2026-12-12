<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table): void {
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
        });

        Schema::create('donation_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('donation_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 16);
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();

            $table->index(['donation_id', 'reviewed_at']);
        });

        $paymentStatusCategoryId = DB::table('master_data_categories')
            ->where('key', 'payment-status')
            ->value('id');

        if ($paymentStatusCategoryId) {
            $now = now();

            DB::table('master_data_items')->updateOrInsert(
                ['master_data_category_id' => $paymentStatusCategoryId, 'key' => 'rejected'],
                [
                    'value' => 'Rejected',
                    'label' => 'Rejected',
                    'sort_order' => 5,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        DB::table('donation_payments')
            ->whereNotNull('verified_at')
            ->orderBy('id')
            ->chunkById(100, function ($payments): void {
                foreach ($payments as $payment) {
                    DB::table('donations')
                        ->where('id', $payment->donation_id)
                        ->update([
                            'reviewed_by' => $payment->verified_by,
                            'reviewed_at' => $payment->verified_at,
                        ]);

                    DB::table('donation_reviews')->insert([
                        'donation_id' => $payment->donation_id,
                        'reviewed_by' => $payment->verified_by,
                        'decision' => 'approved',
                        'review_note' => null,
                        'reviewed_at' => $payment->verified_at,
                        'created_at' => $payment->verified_at,
                        'updated_at' => $payment->verified_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_reviews');

        Schema::table('donations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['reviewed_at', 'review_note']);
        });
    }
};
