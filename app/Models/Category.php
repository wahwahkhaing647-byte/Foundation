<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;

class Category extends BaseModel
{
    use HasFactory;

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
            if ($category->created_by === null && Auth::check()) {
                $category->created_by = Auth::id();
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

}
