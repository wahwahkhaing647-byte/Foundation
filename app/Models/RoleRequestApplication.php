<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class RoleRequestApplication extends BaseModel
{
    protected $table = 'role_request_applications';

    protected $fillable = [
        'user_id',
        'requested_role_id',
        'status_id',
        'request_reason',
        'reviewed_by',
        'reviewed_at',
        'review_note',
        'previous_roles',
    ];

    protected $casts = [
        'user_id'           => 'integer',
        'requested_role_id' => 'integer',
        'status_id'         => 'integer',
        'reviewed_by'       => 'integer',
        'reviewed_at'       => 'datetime',
        'previous_roles'    => 'array',
    ];

    /**
     * User who submitted the role request.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Role requested by the user.
     */
    public function requestedRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'requested_role_id');
    }

    /**
     * Current application status.
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    /**
     * Super Admin who reviewed the application.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function detail(): HasOne
    {
        return $this->hasOne(RoleApplicationDetail::class);
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }
}
