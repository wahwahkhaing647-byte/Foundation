<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donation_certificates', function (Blueprint $table): void {
            $table->unsignedSmallInteger('template_version')->default(1)->after('authorized_signer_role');
        });
    }

    public function down(): void
    {
        Schema::table('donation_certificates', function (Blueprint $table): void {
            $table->dropColumn('template_version');
        });
    }
};
