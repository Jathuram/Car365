<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PermitApplication extends Model
{
    protected $fillable = [
        'reference_number', 'customer_id', 'full_name', 'email', 'phone',
        'nationality', 'passport_number', 'home_licence_number', 'licence_country',
        'arrival_date', 'delivery_method', 'delivery_address', 'vehicle_classes',
        'permit_fee', 'delivery_fee', 'total_fee', 'passport_file_path',
        'licence_file_path', 'status', 'notes', 'admin_notes',
    ];

    protected $casts = [
        'arrival_date' => 'date',
        'vehicle_classes' => 'array',
        'permit_fee' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'total_fee' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
