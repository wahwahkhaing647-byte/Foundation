<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $defaultRoleId = DB::table('roles')
            ->where('guard_name', 'web')
            ->where('name', config('foundation.roles.default', 'user'))
            ->value('id');
        $unassignedUsers = DB::table('users')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('model_has_roles')
                    ->whereColumn('model_has_roles.model_id', 'users.id')
                    ->where('model_has_roles.model_type', User::class);
            });

        if ($defaultRoleId === null && $unassignedUsers->exists()) {
            throw new RuntimeException(
                'Cannot assign the configured default role to existing accounts because that web role does not exist.'
            );
        }

        if ($defaultRoleId !== null) {
            $unassignedUsers->select('id')
                ->orderBy('id')
                ->chunkById(500, function ($users) use ($defaultRoleId): void {
                    DB::table('model_has_roles')->insertOrIgnore(
                        $users->map(fn (object $user): array => [
                            'role_id' => $defaultRoleId,
                            'model_type' => User::class,
                            'model_id' => $user->id,
                        ])->all()
                    );
                });
        }

    }

    public function down(): void
    {
        // Existing role assignments must remain intact when rolling this migration back.
    }
};
