<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('donation_payments', 'amount')) {
            Schema::table('donation_payments', function (Blueprint $table): void {
                $table->decimal('amount', 15, 2)->nullable()->after('donation_id');
            });
        }

        DB::table('donation_payments')->orderBy('id')->chunkById(100, function ($payments): void {
            foreach ($payments as $payment) {
                $donation = DB::table('donations')
                    ->where('id', $payment->donation_id)
                    ->first(['amount', 'status_id', 'reviewed_by', 'reviewed_at', 'confirmed_at']);

                if (! $donation) {
                    throw new RuntimeException("Donation payment {$payment->id} has no donation.");
                }

                $paymentStatus = DB::table('master_data_items')
                    ->join(
                        'master_data_categories',
                        'master_data_categories.id',
                        '=',
                        'master_data_items.master_data_category_id'
                    )
                    ->where('master_data_items.id', $payment->status_id)
                    ->where('master_data_categories.key', 'payment-status')
                    ->value('master_data_items.key');
                $donationStatus = DB::table('master_data_items')
                    ->where('id', $donation->status_id)
                    ->value('key');

                $updates = ['amount' => $donation->amount];

                if ($paymentStatus === 'received' && $donationStatus === 'received') {
                    $updates['verified_by'] = $payment->verified_by ?? $donation->reviewed_by;
                    $updates['verified_at'] = $payment->verified_at
                        ?? $donation->reviewed_at
                        ?? $donation->confirmed_at;
                }

                DB::table('donation_payments')
                    ->where('id', $payment->id)
                    ->update($updates);
            }
        });

        Schema::table('donation_payments', function (Blueprint $table): void {
            $table->decimal('amount', 15, 2)->nullable(false)->change();
        });

        if (! Schema::hasIndex('donation_payments', 'donation_payments_donation_id_index')) {
            Schema::table('donation_payments', function (Blueprint $table): void {
                $table->index('donation_id');
            });
        }

        if (Schema::hasIndex('donation_payments', 'donation_payments_donation_id_unique')) {
            Schema::table('donation_payments', function (Blueprint $table): void {
                $table->dropUnique('donation_payments_donation_id_unique');
            });
        }

        if (! Schema::hasColumn('donation_reviews', 'donation_payment_id')) {
            Schema::table('donation_reviews', function (Blueprint $table): void {
                $table->foreignId('donation_payment_id')
                    ->nullable()
                    ->after('donation_id')
                    ->constrained('donation_payments')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::table('donation_payments')
            ->select('donation_id')
            ->groupBy('donation_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists()) {
            throw new RuntimeException('Cannot restore one-payment-per-donation while multiple payment attempts exist.');
        }

        if (Schema::hasColumn('donation_reviews', 'donation_payment_id')) {
            Schema::table('donation_reviews', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('donation_payment_id');
            });
        }

        if (! Schema::hasIndex('donation_payments', 'donation_payments_donation_id_unique')) {
            Schema::table('donation_payments', function (Blueprint $table): void {
                $table->unique('donation_id');
            });
        }

        if (Schema::hasIndex('donation_payments', 'donation_payments_donation_id_index')) {
            Schema::table('donation_payments', function (Blueprint $table): void {
                $table->dropIndex('donation_payments_donation_id_index');
            });
        }

        if (Schema::hasColumn('donation_payments', 'amount')) {
            Schema::table('donation_payments', function (Blueprint $table): void {
                $table->dropColumn('amount');
            });
        }
    }
};
