<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Media extends BaseModel
{
    use HasFactory;

    protected $table = 'media';

    public $timestamps = false;
    protected $fillable = [
        'url',
        'original_filename',
        'mime_type',
        'size',
        'uploaded_at',
        'mediable_type',
        'mediable_id',
    ];
    /**
     * Polymorphic relationship
     */
    public function mediable()
    {
        return $this->morphTo();
    }

    public function cacheVersion(): string
    {
        return hash('sha256', $this->url);
    }

    public function inlineDataUri(): ?string
    {
        if (! in_array($this->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        $disk = Storage::disk('private');

        if (! $disk->exists($this->url)) {
            return null;
        }

        return 'data:' . $this->mime_type . ';base64,' . base64_encode($disk->get($this->url));
    }
}
