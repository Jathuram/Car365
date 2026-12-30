<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'branch_id', 'customer_code', 'full_name', 'email', 'phone',
        'alternate_phone', 'date_of_birth', 'nationality', 'id_type', 'id_number',
        'driving_licence_no', 'licence_expiry', 'address', 'city',
        'emergency_contact_name', 'emergency_contact_phone', 'photo_path',
        'is_verified', 'is_restricted', 'restriction_reason', 'internal_notes',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'licence_expiry' => 'date',
        'is_verified' => 'boolean',
        'is_restricted' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CustomerDocument::class)->latest();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class)->latest();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('paid_at');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(SecurityDeposit::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class)->latest();
    }

    public function getOutstandingBalanceAttribute(): float
    {
        return (float) $this->bookings()
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->sum('balance_amount');
    }
}
