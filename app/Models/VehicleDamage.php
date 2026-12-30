<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleDamage extends Model
{
    protected $fillable = [
        'vehicle_id', 'booking_id', 'handover_id', 'return_id', 'reported_by',
        'stage', 'location', 'severity', 'description', 'estimated_cost',
        'photo_path', 'is_resolved', 'resolved_at',
    ];

    protected $casts = [
        'estimated_cost' => 'decimal:2',
        'is_resolved' => 'boolean',
        'resolved_at' => 'datetime',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
