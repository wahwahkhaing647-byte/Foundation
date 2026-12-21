<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const ROLE_CHANGE_INITIAL_ASSIGNMENT = 'Initial_Assignment';

    public const ROLE_CHANGE_APPROVAL = 'Approval';

    public const ROLE_CHANGE_DIRECT_ASSIGNMENT = 'Direct_Assignment';

    public const ROLE_CHANGE_LEGACY_CLEANUP = 'Legacy_Cleanup';

    public const ROLE_CHANGE_TYPES = [
        self::ROLE_CHANGE_INITIAL_ASSIGNMENT,
        self::ROLE_CHANGE_APPROVAL,
        self::ROLE_CHANGE_DIRECT_ASSIGNMENT,
        self::ROLE_CHANGE_LEGACY_CLEANUP,
    ];

    protected $fillable = [
        'user_id',
        'action',
        'module',
        'description',
        'subject_type',
        'subject_id',
        'properties',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    protected function performUpdate(Builder $query)
    {
        throw new LogicException('Activity log records are immutable.');
    }

    protected function performDeleteOnModel()
    {
        throw new LogicException('Activity log records are immutable.');
    }
}
