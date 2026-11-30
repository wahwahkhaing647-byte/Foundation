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
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->string('category', 100);
            $table->text('summary');
            $table->string('status', 20)->default('ongoing');
            $table->unsignedTinyInteger('raised_percent')->default(0);
            $table->string('window', 120)->nullable();
            $table->string('period', 120)->nullable();
            $table->text('outcome')->nullable();
            $table->string('note', 500)->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            $table->index(['is_published', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
