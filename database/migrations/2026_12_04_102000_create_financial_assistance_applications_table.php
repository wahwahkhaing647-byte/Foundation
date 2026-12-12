<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_assistance_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('status_id')->constrained('master_data_items')->restrictOnDelete();
            $table->decimal('requested_amount', 15, 2);
            $table->string('contact_phone', 40);
            $table->text('home_address');
            $table->unsignedSmallInteger('family_member_count');
            $table->text('reason');
            $table->decimal('approved_amount', 15, 2)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'project_id', 'status_id'], 'financial_assistance_user_project_status_index');
            $table->index(['status_id', 'created_at'], 'financial_assistance_status_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_assistance_applications');
    }
};
