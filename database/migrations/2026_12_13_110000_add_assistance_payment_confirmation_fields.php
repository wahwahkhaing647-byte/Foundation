<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_assistance_applications', function (Blueprint $table): void {
            $table->timestamp('disbursed_at')->nullable();
            $table->foreignId('disbursed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->index(['disbursed_at', 'received_at'], 'assistance_application_payout_state_index');
        });
    }

    public function down(): void
    {
        Schema::table('financial_assistance_applications', function (Blueprint $table): void {
            $table->dropIndex('assistance_application_payout_state_index');
            $table->dropConstrainedForeignId('disbursed_by');
            $table->dropColumn(['disbursed_at', 'received_at']);
        });
    }
};
