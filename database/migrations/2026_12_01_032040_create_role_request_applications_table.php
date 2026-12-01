<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_request_applications', function (Blueprint $table) {
            $table->id();

            // User who requests a role
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Requested role: assistance-admin or fund-manager
            $table->foreignId('requested_role_id')
                ->constrained('roles')
                ->restrictOnDelete();

            // Pending, Approved, Rejected
            $table->foreignId('status_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->text('request_reason');

            // Super Admin who reviews the request
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();

            $table->timestamps();

            $table->index(
                ['user_id', 'status_id'],
                'role_request_user_status_index'
            );

            $table->index(
                ['requested_role_id', 'status_id'],
                'role_request_role_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_request_applications');
    }
};
