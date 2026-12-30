<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransferBooking extends Model
{
    protected $fillable = [
        'reference_number', 'customer_id', 'transfer_route_id', 'driver_id',
        'pickup_location', 'dropoff_location', 'pickup_at', 'flight_number',
        'passengers', 'luggage', 'vehicle_class', 'full_name', 'email', 'phone',
        'quoted_price', 'status', 'notes',
    ];

    protected $casts = [
        'pickup_at' => 'datetime',
        'quoted_price' => 'decimal:2',
    ];

    public function route()
    {
        return $this->belongsTo(TransferRoute::class, 'transfer_route_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }
}
