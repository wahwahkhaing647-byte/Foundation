<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();

            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();

            $table->string('project_code', 50)->unique();
            $table->string('name', 200);
            $table->text('description')->nullable();

            $table->decimal('target_fund_amount', 15, 2)->default(0);

            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->date('application_start_date')->nullable();
            $table->date('application_deadline')->nullable();

            $table->foreignId('status_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->foreignId('donation_availability_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->foreignId('application_availability_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
