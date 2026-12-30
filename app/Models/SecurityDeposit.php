<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SecurityDeposit extends Model
{
    protected $fillable = [
        'booking_id', 'customer_id', 'branch_id', 'required_amount',
        'collected_amount', 'deducted_amount', 'refunded_amount', 'status', 'notes',
    ];

    protected $casts = [
        'required_amount' => 'decimal:2',
        'collected_amount' => 'decimal:2',
        'deducted_amount' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function getAvailableToRefundAttribute(): float
    {
        return max(0, round((float) $this->collected_amount - (float) $this->deducted_amount - (float) $this->refunded_amount, 2));
    }
}
