<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalAgreement extends Model
{
    protected $fillable = [
        'agreement_number', 'booking_id', 'template_snapshot', 'terms_text',
        'customer_signature', 'staff_signature', 'signed_at', 'generated_by',
        'pdf_path', 'version',
    ];

    protected $casts = ['signed_at' => 'datetime'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
