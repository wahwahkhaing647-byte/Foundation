<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donation_certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('donation_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('donation_payment_id')->unique()->constrained()->restrictOnDelete();
            $table->string('certificate_number', 100)->unique();
            $table->string('file_disk', 32);
            $table->string('file_path');
            $table->string('donor_name');
            $table->string('project_name');
            $table->decimal('amount', 15, 2);
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('authorized_signer_name');
            $table->timestamp('issued_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_certificates');
    }
};
