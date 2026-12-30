<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransferRoute extends Model
{
    protected $fillable = [
        'origin', 'destination', 'distance_km', 'estimated_duration',
        'sedan_price', 'suv_price', 'van_price', 'luxury_price',
        'is_featured', 'is_active',
    ];

    protected $casts = [
        'sedan_price' => 'decimal:2',
        'suv_price' => 'decimal:2',
        'van_price' => 'decimal:2',
        'luxury_price' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function priceForClass(string $class): float
    {
        return (float) match ($class) {
            'suv' => $this->suv_price,
            'van' => $this->van_price,
            'luxury' => $this->luxury_price,
            default => $this->sedan_price,
        };
    }
}
