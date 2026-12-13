<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'payment_method',
        'payment_provider',
        'payment_account_holder',
        'payment_account_number',
        'collection_date',
        'collection_instructions',
        'disbursed_at',
        'disbursed_by',
        'received_at',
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
        'disbursed_at' => 'datetime',
        'disbursed_by' => 'integer',
        'received_at' => 'datetime',
        'collection_date' => 'date',
        'payment_account_number' => 'encrypted',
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

    public function disburser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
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
