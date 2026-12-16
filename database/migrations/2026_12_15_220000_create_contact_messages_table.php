<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('visitor_name', 150)->nullable();
            $table->string('visitor_email', 255)->nullable();

            $table->foreignId('status_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->text('message');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(
                ['status_id', 'created_at'],
                'contact_message_status_created_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
