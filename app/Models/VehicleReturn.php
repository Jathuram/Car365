<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleReturn extends Model
{
    protected $fillable = [
        'return_number', 'booking_id', 'vehicle_id', 'staff_id', 'returned_at',
        'ending_mileage', 'fuel_level', 'overall_condition', 'new_damages_notes',
        'accessories_checklist', 'photos', 'km_driven', 'allowed_km', 'extra_km',
        'extra_km_charge', 'late_hours', 'late_return_charge', 'fuel_charge',
        'damage_charge', 'other_charges', 'total_additional_charges',
        'deposit_held', 'deposit_deducted', 'deposit_refundable',
        'next_vehicle_status', 'notes',
    ];

    protected $casts = [
        'returned_at' => 'datetime',
        'accessories_checklist' => 'array',
        'photos' => 'array',
        'extra_km_charge' => 'decimal:2',
        'late_hours' => 'decimal:2',
        'late_return_charge' => 'decimal:2',
        'fuel_charge' => 'decimal:2',
        'damage_charge' => 'decimal:2',
        'other_charges' => 'decimal:2',
        'total_additional_charges' => 'decimal:2',
        'deposit_held' => 'decimal:2',
        'deposit_deducted' => 'decimal:2',
        'deposit_refundable' => 'decimal:2',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function damages(): HasMany
    {
        return $this->hasMany(VehicleDamage::class, 'return_id');
    }
}
