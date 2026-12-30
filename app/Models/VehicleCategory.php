<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleCategory extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'default_daily_rate',
        'default_deposit', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'default_daily_rate' => 'decimal:2',
        'default_deposit' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'category_id');
    }

    public function seasonalRates(): HasMany
    {
        return $this->hasMany(SeasonalRate::class, 'category_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
