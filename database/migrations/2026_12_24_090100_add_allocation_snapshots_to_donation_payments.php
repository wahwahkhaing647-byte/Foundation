<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donation_payments', function (Blueprint $table): void {
            $table->unsignedTinyInteger('general_support_percentage')->nullable();
            $table->decimal('general_support_amount', 15, 2)->nullable();
            $table->decimal('project_fund_amount', 15, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('donation_payments', function (Blueprint $table): void {
            $table->dropColumn([
                'general_support_percentage',
                'general_support_amount',
                'project_fund_amount',
            ]);
        });
    }
};
