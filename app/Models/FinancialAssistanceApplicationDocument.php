<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialAssistanceApplicationDocument extends BaseModel
{
    protected $fillable = [
        'financial_assistance_application_id',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size',
        'uploaded_by',
    ];

    protected $casts = [
        'financial_assistance_application_id' => 'integer',
        'file_size' => 'integer',
        'uploaded_by' => 'integer',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(FinancialAssistanceApplication::class, 'financial_assistance_application_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
