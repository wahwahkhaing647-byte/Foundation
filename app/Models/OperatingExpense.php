<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class OperatingExpense extends BaseModel
{
    protected $fillable = [
        'expense_code',
        'category_id',
        'status_id',
        'title',
        'description',
        'amount',
        'expense_date',
        'payee_name',
        'payee_reference',
        'created_by',
        'submitted_by',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        parent::booted();

        static::creating(static function (OperatingExpense $expense): void {
            $expense->expense_code ??= 'OPEX-' . Str::upper(Str::random(12));
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'category_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(OperatingExpenseReview::class)->orderByDesc('reviewed_at')->orderByDesc('id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(OperatingExpensePayment::class);
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }
}
