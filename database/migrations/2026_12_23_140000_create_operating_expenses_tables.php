<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operating_expenses', function (Blueprint $table): void {
            $table->id();
            $table->string('expense_code', 50)->unique();
            $table->foreignId('category_id')->constrained('master_data_items')->restrictOnDelete();
            $table->foreignId('status_id')->constrained('master_data_items')->restrictOnDelete();
            $table->string('title');
            $table->text('description');
            $table->decimal('amount', 15, 2);
            $table->date('expense_date');
            $table->string('payee_name');
            $table->string('payee_reference')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['status_id', 'expense_date']);
            $table->index(['category_id', 'expense_date']);
        });

        Schema::create('operating_expense_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('operating_expense_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 16);
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();

            $table->index(['operating_expense_id', 'reviewed_at']);
        });

        Schema::create('operating_expense_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('operating_expense_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('payment_method', 32);
            $table->string('transaction_reference')->nullable();
            $table->string('payment_provider')->nullable();
            $table->date('payment_date');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['payment_method', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operating_expense_payments');
        Schema::dropIfExists('operating_expense_reviews');
        Schema::dropIfExists('operating_expenses');
    }
};
