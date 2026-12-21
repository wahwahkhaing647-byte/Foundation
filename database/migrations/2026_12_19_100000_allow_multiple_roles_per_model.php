<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const UNIQUE_INDEX = 'model_has_roles_one_role_per_model_unique';

    public function up(): void
    {
        $indexExists = collect(Schema::getIndexes('model_has_roles'))
            ->contains(fn (array $index): bool => $index['name'] === self::UNIQUE_INDEX);

        if ($indexExists) {
            Schema::table('model_has_roles', function (Blueprint $table): void {
                $table->dropUnique(self::UNIQUE_INDEX);
            });
        }
    }

    public function down(): void
    {
        // Multiple role assignments may already exist, so restoring this constraint is unsafe.
    }
};
