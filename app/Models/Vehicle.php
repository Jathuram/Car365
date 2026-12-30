<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'branch_id', 'category_id', 'registration_number', 'name', 'brand', 'model',
        'year', 'transmission', 'fuel_type', 'seats', 'color', 'chassis_number',
        'engine_number', 'current_mileage', 'hourly_rate', 'daily_rate', 'weekly_rate',
        'monthly_rate', 'security_deposit', 'included_mileage_per_day', 'extra_km_rate',
        'late_return_hourly_rate', 'ownership_type', 'owner_name', 'insurance_provider',
        'insurance_policy_no', 'insurance_expiry', 'revenue_licence_no',
        'revenue_licence_expiry', 'service_due_date', 'service_due_mileage',
        'status', 'is_featured', 'primary_image', 'features', 'notes',
    ];

    protected $casts = [
        'year' => 'integer',
        'seats' => 'integer',
        'current_mileage' => 'integer',
        'included_mileage_per_day' => 'integer',
        'service_due_mileage' => 'integer',
        'hourly_rate' => 'decimal:2',
        'daily_rate' => 'decimal:2',
        'weekly_rate' => 'decimal:2',
        'monthly_rate' => 'decimal:2',
        'security_deposit' => 'decimal:2',
        'extra_km_rate' => 'decimal:2',
        'late_return_hourly_rate' => 'decimal:2',
        'insurance_expiry' => 'date',
        'revenue_licence_expiry' => 'date',
        'service_due_date' => 'date',
        'is_featured' => 'boolean',
    ];

    public const STATUSES = ['available', 'reserved', 'rented', 'maintenance', 'inactive', 'retired'];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(VehicleCategory::class, 'category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(VehicleImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VehicleDocument::class)->latest();
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(VehicleTransfer::class)->latest('transfer_date');
    }

    public function rates(): HasMany
    {
        return $this->hasMany(VehicleRate::class);
    }

    public function seasonalRates(): HasMany
    {
        return $this->hasMany(SeasonalRate::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class)->latest('start_at');
    }

    public function maintenanceSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class)->latest('expense_date');
    }

    public function damages(): HasMany
    {
        return $this->hasMany(VehicleDamage::class)->latest();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function getImageUrlAttribute(): string
    {
        if ($this->primary_image) {
            if (str_starts_with($this->primary_image, 'http')) {
                // Convert local seeded absolute URLs to relative path so any port works cleanly
                if (preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?(/images/.*)$#', $this->primary_image, $m)) {
                    return asset(ltrim($m[3], '/'));
                }
                return $this->primary_image;
            }
            if (str_starts_with($this->primary_image, 'images/') || str_starts_with($this->primary_image, '/images/')) {
                return asset(ltrim($this->primary_image, '/'));
            }
            return asset('storage/' . ltrim($this->primary_image, '/'));
        }
        return asset('images/vehicle-placeholder.svg');
    }

    public function getFeaturesListAttribute(): array
    {
        if (!$this->features) {
            return ['Air Conditioning', 'Bluetooth', 'Power Steering', 'Airbags'];
        }
        return array_values(array_filter(array_map('trim', explode(',', $this->features))));
    }

    public function scopeRentable($query)
    {
        return $query->whereNotIn('status', ['inactive', 'retired']);
    }

    public function scopeForBranch($query, ?User $user)
    {
        if ($user && !$user->isSuperAdmin() && $user->branch_id) {
            return $query->where('branch_id', $user->branch_id);
        }
        return $query;
    }
}
