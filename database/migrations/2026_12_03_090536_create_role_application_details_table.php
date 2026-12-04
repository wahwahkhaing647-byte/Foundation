<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('role_application_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_request_application_id')
                ->unique()
                ->constrained('role_request_applications')
                ->cascadeOnDelete();
            $table->string('organization_name', 200)->nullable();
            $table->string('job_title', 150)->nullable();
            $table->unsignedSmallInteger('years_of_experience')->nullable();
            $table->string('education', 150)->nullable();
            $table->text('experience_summary')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_application_details');
    }
};
