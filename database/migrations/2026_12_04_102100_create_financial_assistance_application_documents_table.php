<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('financial_assistance_application_documents', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('financial_assistance_application_id');

            $table->foreign(
                'financial_assistance_application_id',
                'fa_docs_application_fk'
            )
                ->references('id')
                ->on('financial_assistance_applications')
                ->cascadeOnDelete();

            $table->string('file_path', 255);
            $table->string('original_filename', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');

            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(
                ['financial_assistance_application_id', 'created_at'],
                'financial_assistance_documents_application_created_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_assistance_application_documents');
    }
};
