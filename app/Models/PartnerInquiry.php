<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerInquiry extends Model
{
    protected $fillable = [
        'reference_number', 'full_name', 'email', 'phone', 'city',
        'vehicle_make_model', 'vehicle_year', 'vehicle_category',
        'registration_number', 'expected_monthly_rate', 'notes', 'status',
    ];

    protected $casts = [
        'expected_monthly_rate' => 'decimal:2',
    ];
}
