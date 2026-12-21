<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $role = DB::table('roles')
                ->where('name', 'assistance-admin')
                ->where('guard_name', 'web')
                ->first(['id']);

            if ($role === null) {
                $legacyRole = DB::table('roles')
                    ->whereIn('name', ['assistant-admin', 'Assistance Admin', 'Assistant Admin'])
                    ->where('guard_name', 'web')
                    ->first(['id']);

                if ($legacyRole !== null) {
                    DB::table('roles')
                        ->where('id', $legacyRole->id)
                        ->update([
                            'name' => 'assistance-admin',
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table('roles')->insert([
                        'name' => 'assistance-admin',
                        'guard_name' => 'web',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Keep shared role data because applications and user assignments may depend on it.
    }
};
