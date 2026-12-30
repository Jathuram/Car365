<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceSchedule extends Model
{
    protected $fillable = [
        'vehicle_id', 'title', 'interval_type', 'interval_days', 'interval_km',
        'next_due_date', 'next_due_mileage', 'last_completed_at',
        'last_completed_mileage', 'reminder_days_before', 'reminder_km_before',
        'is_active',
    ];

    protected $casts = [
        'next_due_date' => 'date',
        'last_completed_at' => 'date',
        'is_active' => 'boolean',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
