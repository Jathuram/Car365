<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'booking_number', 'customer_id', 'vehicle_id', 'pickup_branch_id',
        'return_branch_id', 'driver_id', 'created_by', 'booking_source',
        'rental_type', 'pickup_at', 'return_at', 'actual_return_at',
        'duration_hours', 'duration_days', 'rental_amount', 'weekend_surcharge',
        'seasonal_adjustment', 'long_term_discount', 'driver_charge',
        'delivery_charge', 'collection_charge', 'addons_total', 'discount_amount',
        'discount_reason', 'taxable_amount', 'tax_rate', 'tax_amount',
        'total_amount', 'security_deposit', 'extra_charges_total', 'grand_total',
        'paid_amount', 'balance_amount', 'pricing_snapshot', 'status',
        'cancellation_reason', 'cancelled_at', 'cancelled_by',
        'extension_requested_at', 'requested_return_at', 'cancellation_requested_at',
        'pickup_location', 'dropoff_location', 'notes', 'special_requests',
    ];

    protected $casts = [
        'pickup_at' => 'datetime',
        'return_at' => 'datetime',
        'actual_return_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'extension_requested_at' => 'datetime',
        'requested_return_at' => 'datetime',
        'cancellation_requested_at' => 'datetime',
        'pricing_snapshot' => 'array',
        'rental_amount' => 'decimal:2',
        'weekend_surcharge' => 'decimal:2',
        'seasonal_adjustment' => 'decimal:2',
        'long_term_discount' => 'decimal:2',
        'driver_charge' => 'decimal:2',
        'delivery_charge' => 'decimal:2',
        'collection_charge' => 'decimal:2',
        'addons_total' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'taxable_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'security_deposit' => 'decimal:2',
        'extra_charges_total' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_amount' => 'decimal:2',
    ];

    public const STATUSES = [
        'pending', 'confirmed', 'ready_for_pickup', 'active',
        'completed', 'cancelled', 'no_show',
    ];

    public const BLOCKING_STATUSES = ['pending', 'confirmed', 'ready_for_pickup', 'active'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function pickupBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'pickup_branch_id');
    }

    public function returnBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'return_branch_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(BookingAddon::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->latest('created_at');
    }

    public function agreements(): HasMany
    {
        return $this->hasMany(RentalAgreement::class)->latest('version');
    }

    public function latestAgreement(): HasOne
    {
        return $this->hasOne(RentalAgreement::class)->latestOfMany('version');
    }

    public function handover(): HasOne
    {
        return $this->hasOne(VehicleHandover::class);
    }

    public function vehicleReturn(): HasOne
    {
        return $this->hasOne(VehicleReturn::class);
    }

    public function driverAssignment(): HasOne
    {
        return $this->hasOne(DriverAssignment::class)->latestOfMany();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('paid_at');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest();
    }

    public function securityDeposit(): HasOne
    {
        return $this->hasOne(SecurityDeposit::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class)->latest();
    }

    public function damages(): HasMany
    {
        return $this->hasMany(VehicleDamage::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(VehicleInspection::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'active' && $this->return_at && $this->return_at->isPast();
    }

    public function recalculateFinancials(): void
    {
        $paidRental = (float) $this->payments()
            ->where('status', 'completed')
            ->where('payment_type', '!=', 'deposit')
            ->sum('amount');

        $grand = round((float) $this->total_amount + (float) $this->extra_charges_total, 2);
        $balance = max(0, round($grand - $paidRental, 2));

        $this->forceFill([
            'grand_total' => $grand,
            'paid_amount' => round($paidRental, 2),
            'balance_amount' => $balance,
        ])->save();

        // Sync invoices payment figures
        foreach ($this->invoices()->where('status', '!=', 'void')->get() as $invoice) {
            $invPaid = (float) $invoice->payments()->where('status', 'completed')->where('payment_type', '!=', 'deposit')->sum('amount');
            if ($invPaid <= 0 && $this->invoices()->where('status', '!=', 'void')->count() === 1) {
                $invPaid = $paidRental;
            }
            $invBal = max(0, round((float) $invoice->total_amount - $invPaid, 2));
            $invStatus = $invBal <= 0.01 ? 'paid' : ($invPaid > 0 ? 'partially_paid' : 'unpaid');
            $invoice->update([
                'paid_amount' => round($invPaid, 2),
                'balance_amount' => $invBal,
                'status' => $invStatus,
            ]);
        }
    }

    public function scopeForBranch($query, ?User $user)
    {
        if ($user && !$user->isSuperAdmin() && $user->branch_id) {
            return $query->where(function ($q) use ($user) {
                $q->where('pickup_branch_id', $user->branch_id)
                  ->orWhere('return_branch_id', $user->branch_id);
            });
        }
        return $query;
    }
}
