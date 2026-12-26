<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class Project extends BaseModel
{
    use HasFactory;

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
        'completed_at',
        'completed_by',
        'completion_balance',

        'created_by',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'target_fund_amount' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'application_start_date' => 'date',
        'application_deadline' => 'date',
        'status_id' => 'integer',
        'completed_at' => 'datetime',
        'completed_by' => 'integer',
        'completion_balance' => 'decimal:2',

        'created_by' => 'integer',
    ];

    protected static function booted(): void
    {
        parent::booted();

        static::creating(static function (Project $project): void {
            if (blank($project->project_code)) {
                $project->project_code = 'PRJ-'.Str::upper(Str::random(12));
            }

            if ($project->created_by === null && Auth::check()) {
                $project->created_by = Auth::id();
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function isDonationOpen(): bool
    {
        $today = today();

        return ! $this->isCompleted()
            && $this->status?->key === 'active'
            && ($this->start_date === null || $today->gte($this->start_date))
            && ($this->end_date === null || $today->lte($this->end_date));
    }

    public function isApplicationOpen(): bool
    {
        $today = today();

        return ! $this->isCompleted()
            && $this->status?->key === 'active'
            && ($this->application_start_date === null
                || $today->gte($this->application_start_date));
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable')->orderBy('media.id');
    }

    public function financialAssistanceApplications(): HasMany
    {
        return $this->hasMany(FinancialAssistanceApplication::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }
}
