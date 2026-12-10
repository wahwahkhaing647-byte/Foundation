<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table): void {
            $table->string('address_line_1')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('addresses')->whereNull('address_line_1')->exists()) {
            throw new \RuntimeException('Cannot make addresses.address_line_1 required while NULL address records exist.');
        }

        Schema::table('addresses', function (Blueprint $table): void {
            $table->string('address_line_1')->nullable(false)->change();
        });
    }
};
