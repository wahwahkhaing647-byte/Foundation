<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class DonationPayment extends BaseModel
{
    public const METHOD_CASH = 'cash';

    public const METHODS = [
        'kpay' => 'KPay',
        'wavepay' => 'WavePay',
        'bank_transfer' => 'Bank Transfer',
        self::METHOD_CASH => 'Cash',
    ];

    protected $fillable = [
        'donation_id',
        'amount',
        'selected_general_support_percentage',
        'method',
        'transaction_reference',
        'status_id',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'verified_at' => 'datetime',
            'general_support_percentage' => 'integer',
            'selected_general_support_percentage' => 'integer',
            'general_support_amount' => 'decimal:2',
            'project_fund_amount' => 'decimal:2',
        ];
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHODS[$this->method] ?? ucfirst(str_replace('_', ' ', $this->method));
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status?->label ?? $this->status?->value ?? 'Unknown';
    }
}
