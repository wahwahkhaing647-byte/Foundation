<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use HasFactory;

    /**
     * Applications requesting this role.
     */
    public function roleApplications(): HasMany
    {
        return $this->hasMany(
            RoleRequestApplication::class,
            'requested_role_id'
        );
    }
}
