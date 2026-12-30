<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleInspection extends Model
{
    protected $fillable = [
        'vehicle_id', 'booking_id', 'stage', 'inspected_by', 'inspected_at',
        'exterior_status', 'interior_status', 'tires_status', 'lights_status',
        'engine_status', 'checklist', 'notes',
    ];

    protected $casts = [
        'inspected_at' => 'datetime',
        'checklist' => 'array',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }
}
