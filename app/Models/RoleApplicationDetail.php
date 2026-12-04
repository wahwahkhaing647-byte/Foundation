<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoleApplicationDetail extends BaseModel
{
    protected $table = 'role_application_details';

    protected $fillable = [
        'role_request_application_id',
        'organization_name',
        'job_title',
        'years_of_experience',
        'education',
        'experience_summary',
    ];

    protected $casts = [
        'role_request_application_id' => 'integer',
        'years_of_experience'         => 'integer',
    ];

    public function roleRequestApplication(): BelongsTo
    {
        return $this->belongsTo(
            RoleRequestApplication::class,
            'role_request_application_id'
        );
    }
}
