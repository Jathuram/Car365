<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleHandover extends Model
{
    protected $fillable = [
        'handover_number', 'booking_id', 'vehicle_id', 'staff_id', 'handover_at',
        'starting_mileage', 'fuel_level', 'overall_condition', 'existing_damages_notes',
        'accessories_checklist', 'photos', 'customer_acknowledged',
        'documents_verified', 'payment_verified', 'customer_signature',
        'staff_signature', 'notes',
    ];

    protected $casts = [
        'handover_at' => 'datetime',
        'accessories_checklist' => 'array',
        'photos' => 'array',
        'customer_acknowledged' => 'boolean',
        'documents_verified' => 'boolean',
        'payment_verified' => 'boolean',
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
        return $this->hasMany(VehicleDamage::class, 'handover_id');
    }
}
