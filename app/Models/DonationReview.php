<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonationReview extends BaseModel
{
    public const DECISION_APPROVED = 'approved';
    public const DECISION_REJECTED = 'rejected';

    protected $fillable = [
        'donation_id',
        'donation_payment_id',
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

    public function payment(): BelongsTo
    {
        return $this->belongsTo(DonationPayment::class, 'donation_payment_id');
    }

    public function getDecisionLabelAttribute(): string
    {
        if ($this->donation_payment_id !== null) {
            return $this->decision === self::DECISION_APPROVED
                ? 'Payment verified'
                : 'Payment rejected';
        }

        return match ($this->decision) {
            self::DECISION_APPROVED => 'Approved',
            self::DECISION_REJECTED => 'Rejected',
            default => ucfirst($this->decision),
        };
    }
}
