<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donation_payments', function (Blueprint $table): void {
            $table->foreignId('status_id')
                ->nullable()
                ->after('status')
                ->constrained('master_data_items')
                ->restrictOnDelete();
        });

        $categoryId = DB::table('master_data_categories')
            ->where('key', 'payment-status')
            ->value('id');
        $payments = DB::table('donation_payments')->get(['id', 'status']);

        if ($categoryId === null && $payments->isNotEmpty()) {
            throw new RuntimeException('Cannot migrate donation payment statuses without the payment-status category.');
        }

        foreach ($payments as $payment) {
            $statusId = DB::table('master_data_items')
                ->where('master_data_category_id', $categoryId)
                ->where('key', $payment->status)
                ->value('id');

            if ($statusId === null) {
                $label = match ($payment->status) {
                    'submitted' => 'Awaiting admin review',
                    'awaiting_collection' => 'Awaiting cash collection',
                    default => ucwords(str_replace('_', ' ', $payment->status)),
                };
                $now = now();

                $statusId = DB::table('master_data_items')->insertGetId([
                    'master_data_category_id' => $categoryId,
                    'key' => $payment->status,
                    'value' => $label,
                    'label' => $label,
                    'sort_order' => 0,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('donation_payments')
                ->where('id', $payment->id)
                ->update(['status_id' => $statusId]);
        }

        Schema::table('donation_payments', function (Blueprint $table): void {
            $table->dropIndex(['method', 'status']);
            $table->dropColumn('status');
            $table->unsignedBigInteger('status_id')->nullable(false)->change();
            $table->index(['method', 'status_id']);
        });
    }

    public function down(): void
    {
        Schema::table('donation_payments', function (Blueprint $table): void {
            $table->string('status', 32)->nullable()->after('method');
        });

        $payments = DB::table('donation_payments')->get(['id', 'status_id']);

        foreach ($payments as $payment) {
            $statusKey = DB::table('master_data_items')
                ->where('id', $payment->status_id)
                ->value('key');

            if ($statusKey === null) {
                throw new RuntimeException("Cannot restore donation payment {$payment->id} status.");
            }

            DB::table('donation_payments')
                ->where('id', $payment->id)
                ->update(['status' => $statusKey]);
        }

        Schema::table('donation_payments', function (Blueprint $table): void {
            $table->dropIndex(['method', 'status_id']);
            $table->dropConstrainedForeignId('status_id');
            $table->string('status', 32)->nullable(false)->change();
            $table->index(['method', 'status']);
        });
    }
};
