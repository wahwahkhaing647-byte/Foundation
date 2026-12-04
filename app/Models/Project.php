<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Project extends BaseModel
{
    protected $fillable = [
        'category_id',
        'project_code',
        'name',
        'description',
        'target_fund_amount',
        'start_date',
        'end_date',
        'application_start_date',
        'application_deadline',
        'status_id',
        'donation_availability_id',
        'application_availability_id',
        'created_by',
    ];

    protected $casts = [
        'category_id'                 => 'integer',
        'target_fund_amount'          => 'decimal:2',
        'start_date'                  => 'date',
        'end_date'                    => 'date',
        'application_start_date'      => 'date',
        'application_deadline'        => 'date',
        'status_id'                   => 'integer',
        'donation_availability_id'    => 'integer',
        'application_availability_id' => 'integer',
        'created_by'                  => 'integer',
    ];

    public function defaultSelectColumns(): array
    {
        return array_values(array_unique([
            ...parent::defaultSelectColumns(),
            'created_at',
            'updated_at',
        ]));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function donationAvailability(): BelongsTo
    {
        return $this->belongsTo(
            MasterDataItem::class,
            'donation_availability_id'
        );
    }

    public function applicationAvailability(): BelongsTo
    {
        return $this->belongsTo(
            MasterDataItem::class,
            'application_availability_id'
        );
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function financialAssistanceApplications(): HasMany
    {
        return $this->hasMany(FinancialAssistanceApplication::class);
    }
}
