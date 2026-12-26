<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonationCertificate extends BaseModel
{
    protected $fillable = [
        'donation_id',
        'donation_payment_id',
        'certificate_number',
        'file_disk',
        'file_path',
        'donor_name',
        'project_name',
        'amount',
        'issued_by',
        'authorized_signer_name',
        'authorized_signer_role',
        'template_version',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'template_version' => 'integer',
            'issued_at' => 'datetime',
        ];
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(DonationPayment::class, 'donation_payment_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
