<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    protected $fillable = [
        'code', 'description', 'discount_type', 'discount_value',
        'min_order_amount', 'max_discount_amount', 'usage_limit',
        'used_count', 'valid_from', 'valid_until', 'is_active',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
        'max_discount_amount' => 'decimal:2',
        'valid_from' => 'date',
        'valid_until' => 'date',
        'is_active' => 'boolean',
    ];

    public function calculateDiscount(float $subtotal): array
    {
        if (!$this->is_active) {
            return ['valid' => false, 'amount' => 0.0, 'message' => 'This promo code is currently inactive.'];
        }
        $today = now()->startOfDay();
        if ($this->valid_from && $today->lt($this->valid_from)) {
            return ['valid' => false, 'amount' => 0.0, 'message' => 'This promo code is not yet valid.'];
        }
        if ($this->valid_until && $today->gt($this->valid_until)) {
            return ['valid' => false, 'amount' => 0.0, 'message' => 'This promo code has expired.'];
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return ['valid' => false, 'amount' => 0.0, 'message' => 'This promo code has reached its redemption limit.'];
        }
        if ($subtotal < (float) $this->min_order_amount) {
            return ['valid' => false, 'amount' => 0.0, 'message' => 'Minimum rental total of ' . money($this->min_order_amount) . ' required.'];
        }

        $discount = $this->discount_type === 'percent'
            ? round($subtotal * ((float) $this->discount_value / 100), 2)
            : round((float) $this->discount_value, 2);

        if ($this->max_discount_amount !== null && (float) $this->max_discount_amount > 0) {
            $discount = min($discount, (float) $this->max_discount_amount);
        }
        $discount = min($discount, $subtotal);

        return [
            'valid' => true,
            'amount' => $discount,
            'message' => "{$this->code} applied: -" . money($discount),
        ];
    }
}
