<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add verification_purpose to existing Master Data Categories.
        $category = DB::table('master_data_categories')
            ->where('key', 'verification_purpose')
            ->first();

        if (! $category) {
            $categoryId = DB::table('master_data_categories')
                ->insertGetId([
                    'key'         => 'verification_purpose',
                    'name'        => 'Verification Purpose',
                    'description' => 'Purpose of user verification codes.',
                    'sort_order'  => 0,
                    'is_active'   => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
        } else {
            $categoryId = $category->id;
        }

        // Add email_verification value.
        DB::table('master_data_items')->updateOrInsert(
            [
                'master_data_category_id' => $categoryId,
                'key'                     => 'email_verification',
            ],
            [
                'value'       => 'email_verification',
                'label'       => 'Email Verification',
                'description' => 'Verify user email address using OTP.',
                'sort_order'  => 1,
                'is_active'   => true,
                'updated_at'  => now(),
                'created_at'  => now(),
            ]
        );

        // Create user_verifications table.
        Schema::create('user_verifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('purpose_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();

            $table->string('otp_hash', 255);
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedInteger('max_attempts')->default(5);

            $table->dateTime('expires_at');
            $table->dateTime('used_at')->nullable();
            $table->dateTime('revoked_at')->nullable();

            $table->timestamp('created_at')->nullable();

            $table->index('user_id');
            $table->index('purpose_id');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_verifications');

        $category = DB::table('master_data_categories')
            ->where('key', 'verification_purpose')
            ->first();

        if ($category) {
            DB::table('master_data_items')
                ->where('master_data_category_id', $category->id)
                ->where('key', 'email_verification')
                ->delete();

            // Delete the category only if it has no remaining items.
            $hasItems = DB::table('master_data_items')
                ->where('master_data_category_id', $category->id)
                ->exists();

            if (! $hasItems) {
                DB::table('master_data_categories')
                    ->where('id', $category->id)
                    ->delete();
            }
        }
    }
};
