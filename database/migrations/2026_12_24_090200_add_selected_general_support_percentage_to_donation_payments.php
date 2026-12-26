<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donation_payments', function (Blueprint $table): void {
            $table->unsignedTinyInteger('selected_general_support_percentage')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('donation_payments', function (Blueprint $table): void {
            $table->dropColumn('selected_general_support_percentage');
        });
    }
};
