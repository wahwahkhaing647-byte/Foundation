<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_assignment_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('previous_role_id')->nullable()->constrained('roles')->nullOnDelete();
            $table->foreignId('target_role_id')->constrained('roles')->restrictOnDelete();
            $table->json('previous_role_ids')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['assigned_by', 'status']);
            $table->index(['target_role_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_assignment_changes');
    }
};
