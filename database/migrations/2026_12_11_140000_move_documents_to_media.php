<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('documents')) {
            return;
        }

        DB::table('documents')
            ->orderBy('id')
            ->chunk(500, function ($documents): void {
                foreach ($documents as $document) {
                    $alreadyMoved = DB::table('media')
                        ->where('mediable_type', $document->documentable_type)
                        ->where('mediable_id', $document->documentable_id)
                        ->where('url', $document->file_path)
                        ->exists();

                    if ($alreadyMoved) {
                        continue;
                    }

                    DB::table('media')->insert([
                        'mediable_type' => $document->documentable_type,
                        'mediable_id' => $document->documentable_id,
                        'url' => $document->file_path,
                        'original_filename' => $document->original_filename,
                        'mime_type' => $document->mime_type,
                        'size' => $document->file_size,
                        'uploaded_at' => $document->created_at ?? now(),
                    ]);
                }
            });

        Schema::drop('documents');
    }

    public function down(): void
    {
        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->string('documentable_type', 100);
            $table->unsignedBigInteger('documentable_id');
            $table->foreignId('document_type_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();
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
                ['documentable_type', 'documentable_id'],
                'documents_documentable_index'
            );
            $table->index(
                ['document_type_id', 'created_at'],
                'documents_type_created_index'
            );
        });
    }
};
