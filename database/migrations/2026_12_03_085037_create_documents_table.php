<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();

            // Polymorphic relationship
            $table->string('documentable_type', 100);
            $table->unsignedBigInteger('documentable_id');

            // Document classification
            $table->foreignId('document_type_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            // File information
            $table->string('file_path', 255);
            $table->string('original_filename', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');

            // User who uploaded the document
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Indexes
            $table->index(
                ['documentable_type', 'documentable_id'],
                'documents_documentable_index'
            );

            $table->index(
                ['document_type_id', 'created_at'],
                'documents_type_created_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
