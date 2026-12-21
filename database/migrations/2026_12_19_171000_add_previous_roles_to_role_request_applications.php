<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('role_request_applications', function (Blueprint $table): void {
            $table->json('previous_roles')->nullable()->after('review_note');
        });
    }

    public function down(): void
    {
        throw new \RuntimeException('Role review snapshots must be retained.');
    }
};
