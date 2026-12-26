<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeneralSupportSetting extends Model
{
    public const DEFAULT_ALLOCATION_PERCENTAGE = 10;

    protected $fillable = ['allocation_percentage'];

    protected function casts(): array
    {
        return ['allocation_percentage' => 'integer'];
    }
}
