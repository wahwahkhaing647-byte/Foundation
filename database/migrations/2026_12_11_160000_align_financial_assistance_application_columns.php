<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('financial_assistance_applications', 'current_situation')) {
            Schema::table('financial_assistance_applications', function (Blueprint $table): void {
                $table->dropColumn('current_situation');
            });
        }

        if (! Schema::hasColumn('financial_assistance_applications', 'approved_amount')) {
            Schema::table('financial_assistance_applications', function (Blueprint $table): void {
                $table->decimal('approved_amount', 15, 2)->nullable()->after('reason');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('financial_assistance_applications', 'approved_amount')) {
            Schema::table('financial_assistance_applications', function (Blueprint $table): void {
                $table->dropColumn('approved_amount');
            });
        }

        if (! Schema::hasColumn('financial_assistance_applications', 'current_situation')) {
            Schema::table('financial_assistance_applications', function (Blueprint $table): void {
                $table->text('current_situation')->nullable()->after('reason');
            });
        }
    }
};
