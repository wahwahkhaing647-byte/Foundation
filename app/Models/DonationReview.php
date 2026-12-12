<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonationReview extends BaseModel
{
    public const DECISION_APPROVED = 'approved';
    public const DECISION_REJECTED = 'rejected';

    protected $fillable = [
        'donation_id',
        'reviewed_by',
        'decision',
        'review_note',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_by' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getDecisionLabelAttribute(): string
    {
        return match ($this->decision) {
            self::DECISION_APPROVED => 'Approved (test)',
            self::DECISION_REJECTED => 'Rejected',
            default => ucfirst($this->decision),
        };
    }
}
