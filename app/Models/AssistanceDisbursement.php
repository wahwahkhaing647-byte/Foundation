<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssistanceDisbursement extends BaseModel
{
    protected $fillable = [
        'financial_assistance_application_id',
        'payment_method',
        'payment_provider',
        'payment_account_holder',
        'payment_account_number',
        'collection_date',
        'collection_instructions',
        'disbursed_at',
        'disbursed_by',
        'received_at',
    ];

    protected $casts = [
        'financial_assistance_application_id' => 'integer',
        'collection_date' => 'date',
        'disbursed_at' => 'datetime',
        'disbursed_by' => 'integer',
        'received_at' => 'datetime',
        'payment_account_number' => 'encrypted',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(FinancialAssistanceApplication::class, 'financial_assistance_application_id');
    }

    public function disburser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }
}
