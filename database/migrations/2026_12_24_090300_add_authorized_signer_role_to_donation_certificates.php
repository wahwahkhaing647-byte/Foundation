<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donation_certificates', function (Blueprint $table): void {
            $table->string('authorized_signer_role')->nullable()->after('authorized_signer_name');
        });
    }

    public function down(): void
    {
        Schema::table('donation_certificates', function (Blueprint $table): void {
            $table->dropColumn('authorized_signer_role');
        });
    }
};
