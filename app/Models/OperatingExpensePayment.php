<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class OperatingExpensePayment extends BaseModel
{
    public const METHODS = [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank Transfer',
        'kbzpay' => 'KBZPay',
        'wavepay' => 'WavePay',
        'other' => 'Other',
    ];

    protected $fillable = [
        'operating_expense_id',
        'amount',
        'payment_method',
        'transaction_reference',
        'payment_provider',
        'payment_date',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(OperatingExpense::class, 'operating_expense_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHODS[$this->payment_method] ?? ucfirst(str_replace('_', ' ', $this->payment_method));
    }
}
