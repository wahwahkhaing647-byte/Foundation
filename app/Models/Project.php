<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Project extends BaseModel
{
    protected $fillable = [
        'title',
        'slug',
        'category',
        'summary',
        'status',
        'raised_percent',
        'window',
        'period',
        'outcome',
        'note',
        'is_published',
    ];

    protected $casts = [
        'raised_percent' => 'integer',
        'is_published' => 'boolean',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function getCategorySlugAttribute(): string
    {
        return Str::slug($this->category);
    }

    public function getUrlAttribute(): string
    {
        return route('projects.show', ['projectSlug' => $this->slug]);
    }
}
