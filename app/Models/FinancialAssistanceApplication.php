<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class FinancialAssistanceApplication extends BaseModel
{
    protected $fillable = [
        'project_id',
        'user_id',
        'status_id',
        'requested_amount',
        'approved_amount',
        'contact_phone',
        'home_address',
        'family_member_count',
        'reason',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected $casts = [
        'project_id' => 'integer',
        'user_id' => 'integer',
        'status_id' => 'integer',
        'requested_amount' => 'decimal:2',
        'approved_amount' => 'decimal:2',
        'family_member_count' => 'integer',
        'reviewed_by' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function disbursement(): HasOne
    {
        return $this->hasOne(AssistanceDisbursement::class, 'financial_assistance_application_id');
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->user_id === (int) $user->id;
    }

    public function isPending(): bool
    {
        return $this->status?->key === 'pending';
    }
}
