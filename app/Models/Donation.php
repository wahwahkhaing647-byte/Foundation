<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Donation extends BaseModel
{
    public function scopeForFinancialCalculations(Builder $query): Builder
    {
        return $query->whereKeyNot(1);
    }

    protected $fillable = [
        'user_id',
        'project_id',
        'donation_code',
        'amount',
        'status_id',
        'donated_at',
        'confirmed_at',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:2',
            'donated_at'   => 'datetime',
            'confirmed_at' => 'datetime',
            'reviewed_by'  => 'integer',
            'reviewed_at'  => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        parent::booted();

        static::creating(static function (Donation $donation): void {
            $donation->donation_code ??= 'DON-' . Str::upper(Str::random(12));
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DonationPayment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(DonationPayment::class)->latestOfMany();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(DonationReview::class)->orderByDesc('reviewed_at')->orderByDesc('id');
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(DonationCertificate::class);
    }

}
