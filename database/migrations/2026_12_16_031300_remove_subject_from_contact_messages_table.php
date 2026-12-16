<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            ! Schema::hasTable('contact_messages')
            || ! Schema::hasColumn('contact_messages', 'subject_id')
        ) {
            return;
        }

        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->dropForeign(['subject_id']);
            $table->dropIndex('contact_message_subject_status_index');
            $table->dropColumn('subject_id');
        });
    }

    public function down(): void
    {
        if (
            ! Schema::hasTable('contact_messages')
            || Schema::hasColumn('contact_messages', 'subject_id')
        ) {
            return;
        }

        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->foreignId('subject_id')
                ->nullable()
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->index(
                ['subject_id', 'status_id'],
                'contact_message_subject_status_index'
            );
        });
    }
};
