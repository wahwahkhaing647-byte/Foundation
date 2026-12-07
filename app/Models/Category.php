<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Category extends BaseModel
{
    protected $fillable = [
        'name',
        'description',
        'created_by',
        'status_id',
    ];

    protected $casts = [
        'created_by' => 'integer',
        'status_id'  => 'integer',
    ];

    protected static function booted(): void
    {
        parent::booted();

        static::creating(static function (Category $category): void {
            if ($category->created_by === null) {
                $category->created_by = auth()->id();
            }
        });
    }

    public function defaultSelectColumns(): array
    {
        return array_values(array_unique([
            ...parent::defaultSelectColumns(),
            'created_at',
            'updated_at',
        ]));
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'category_id');
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }
}
