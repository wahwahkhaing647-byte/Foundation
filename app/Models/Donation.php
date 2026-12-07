<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Donation extends BaseModel
{
    protected $fillable = [
        'user_id',
        'project_id',
        'donation_code',
        'amount',
        'status_id',
        'donated_at',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:2',
            'donated_at'   => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
