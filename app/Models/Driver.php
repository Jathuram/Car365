<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'branch_id', 'driver_code', 'full_name', 'phone', 'email',
        'nic_number', 'licence_number', 'licence_expiry', 'daily_rate',
        'allowance_per_day', 'status', 'joining_date', 'emergency_contact',
        'address', 'notes', 'rating_avg',
    ];

    protected $casts = [
        'licence_expiry' => 'date',
        'joining_date' => 'date',
        'daily_rate' => 'decimal:2',
        'allowance_per_day' => 'decimal:2',
        'rating_avg' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(DriverAssignment::class)->latest('start_at');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
