<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\Driver;
use App\Models\SeasonalRate;
use App\Models\Setting;
use App\Models\Vehicle;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class PricingService
{
    /**
     * Calculate complete server-side rental quote and snapshot.
     *
     * @param  array<int|array{id:int,quantity?:int}>  $addons
     */
    public function calculate(
        Vehicle $vehicle,
        Carbon|string $pickupAt,
        Carbon|string $returnAt,
        string $rentalType = 'self_drive',
        ?Driver $driver = null,
        array $addons = [],
        float $deliveryCharge = 0,
        float $collectionCharge = 0,
        float $manualDiscount = 0,
        ?float $overrideTaxRate = null
    ): array {
        $start = $pickupAt instanceof Carbon ? $pickupAt->copy() : Carbon::parse($pickupAt);
        $end = $returnAt instanceof Carbon ? $returnAt->copy() : Carbon::parse($returnAt);

        if ($end->lessThanOrEqualTo($start)) {
            throw new \InvalidArgumentException('Return date and time must be after pickup date and time.');
        }

        $totalSeconds = $start->diffInSeconds($end);
        $totalMinutes = (int) floor(($totalSeconds + 5) / 60);
        $durationHours = max(1, (int) ceil($totalMinutes / 60));
        $durationDays = max(1, (int) ceil($durationHours / 24));

        // Base rate tier selection (hourly if < 24h & hourly_rate > 0, monthly >= 30d, weekly >= 7d, else daily)
        $rateTier = 'daily';
        $baseRental = 0.0;
        $dailyRate = (float) $vehicle->daily_rate;
        $weeklyRate = (float) ($vehicle->weekly_rate > 0 ? $vehicle->weekly_rate : $dailyRate * 6.3);
        $monthlyRate = (float) ($vehicle->monthly_rate > 0 ? $vehicle->monthly_rate : $dailyRate * 24);
        $hourlyRate = (float) ($vehicle->hourly_rate > 0 ? $vehicle->hourly_rate : round($dailyRate / 6, 2));

        if ($durationHours < 24 && $durationHours <= 8 && (float) $vehicle->hourly_rate > 0) {
            $rateTier = 'hourly';
            $baseRental = round($hourlyRate * $durationHours, 2);
        } elseif ($durationDays >= 30) {
            $rateTier = 'monthly';
            $months = intdiv($durationDays, 30);
            $remDays = $durationDays % 30;
            $baseRental = round(($months * $monthlyRate) + ($remDays * $dailyRate), 2);
        } elseif ($durationDays >= 7) {
            $rateTier = 'weekly';
            $weeks = intdiv($durationDays, 7);
            $remDays = $durationDays % 7;
            $baseRental = round(($weeks * $weeklyRate) + ($remDays * $dailyRate), 2);
        } else {
            $rateTier = 'daily';
            $baseRental = round($durationDays * $dailyRate, 2);
        }

        // Evaluate seasonal & weekend adjustments day by day (for daily+ bookings)
        $weekendSurchargePct = (float) Setting::getValue('weekend_surcharge_percent', 10);
        $seasonalAdjustment = 0.0;
        $weekendSurcharge = 0.0;
        $appliedSeasons = [];

        if ($rateTier !== 'hourly') {
            $seasons = SeasonalRate::query()
                ->where('is_active', true)
                ->where(function ($q) use ($vehicle) {
                    $q->where('vehicle_id', $vehicle->id)
                      ->orWhere('category_id', $vehicle->category_id)
                      ->orWhere(function ($q2) {
                          $q2->whereNull('vehicle_id')->whereNull('category_id');
                      });
                })
                ->whereDate('start_date', '<=', $end->toDateString())
                ->whereDate('end_date', '>=', $start->toDateString())
                ->orderByDesc('priority')
                ->get();

            $period = CarbonPeriod::create($start->copy()->startOfDay(), $durationDays - 1 > 0 ? $start->copy()->startOfDay()->addDays($durationDays - 1) : $start->copy()->startOfDay());

            foreach ($period as $day) {
                $matched = $seasons->first(function (SeasonalRate $s) use ($day, $vehicle) {
                    if ($day->lt($s->start_date) || $day->gt($s->end_date)) {
                        return false;
                    }
                    if ($s->vehicle_id && (int) $s->vehicle_id !== (int) $vehicle->id) {
                        return false;
                    }
                    if ($s->category_id && (int) $s->category_id !== (int) $vehicle->category_id) {
                        return false;
                    }
                    return true;
                });

                $dayBase = $baseRental / $durationDays;

                if ($matched) {
                    $appliedSeasons[$matched->name] = true;
                    if ($matched->flat_override !== null && (float) $matched->flat_override > 0) {
                        $seasonalAdjustment += ((float) $matched->flat_override - $dayBase);
                    } elseif ((float) $matched->multiplier !== 1.0) {
                        $seasonalAdjustment += $dayBase * ((float) $matched->multiplier - 1.0);
                    }
                    if ($day->isWeekend() && (float) $matched->weekend_multiplier > 1.0) {
                        $weekendSurcharge += $dayBase * ((float) $matched->weekend_multiplier - 1.0);
                    }
                } elseif ($day->isWeekend() && $weekendSurchargePct > 0 && $durationDays < 7) {
                    $weekendSurcharge += $dayBase * ($weekendSurchargePct / 100);
                }
            }
        }

        $seasonalAdjustment = round($seasonalAdjustment, 2);
        $weekendSurcharge = round($weekendSurcharge, 2);

        // Long-term discount (only if pure daily pricing wasn't already discounted, or extra perk >= 14 days)
        $longTermPct = 0.0;
        if ($durationDays >= 30 && (float) $vehicle->monthly_rate <= 0) {
            $longTermPct = (float) Setting::getValue('monthly_discount_percent', 15);
        } elseif ($durationDays >= 14) {
            $longTermPct = (float) Setting::getValue('long_term_discount_percent', 5);
        }
        $longTermDiscount = $longTermPct > 0 ? round($baseRental * ($longTermPct / 100), 2) : 0.0;

        // Driver charges
        $driverCharge = 0.0;
        $driverDailyRate = 0.0;
        if ($rentalType === 'chauffeur') {
            $driverDailyRate = $driver ? (float) $driver->daily_rate : (float) Setting::getValue('default_driver_daily_rate', 3500);
            $driverCharge = round($driverDailyRate * $durationDays, 2);
        }

        // Add-ons
        $addonLines = [];
        $addonsTotal = 0.0;
        foreach ($addons as $item) {
            $addonId = is_array($item) ? (int) ($item['id'] ?? 0) : (int) $item;
            $qty = is_array($item) ? max(1, (int) ($item['quantity'] ?? 1)) : 1;
            if (!$addonId) {
                continue;
            }
            $addon = Addon::find($addonId);
            if (!$addon || !$addon->is_active) {
                continue;
            }
            $unit = (float) $addon->price;
            $lineTotal = $addon->pricing_type === 'per_day'
                ? round($unit * $qty * $durationDays, 2)
                : round($unit * $qty, 2);
            $addonsTotal += $lineTotal;
            $addonLines[] = [
                'addon_id' => $addon->id,
                'name' => $addon->name,
                'pricing_type' => $addon->pricing_type,
                'unit_price' => $unit,
                'quantity' => $qty,
                'total_price' => $lineTotal,
            ];
        }
        $addonsTotal = round($addonsTotal, 2);

        $deliveryCharge = max(0, round($deliveryCharge, 2));
        $collectionCharge = max(0, round($collectionCharge, 2));
        $manualDiscount = max(0, round($manualDiscount, 2));

        $subtotalBeforeDiscount = $baseRental + $seasonalAdjustment + $weekendSurcharge + $driverCharge + $deliveryCharge + $collectionCharge + $addonsTotal;
        $totalDiscount = min($subtotalBeforeDiscount, $longTermDiscount + $manualDiscount);
        $taxableAmount = max(0, round($subtotalBeforeDiscount - $totalDiscount, 2));

        $taxRate = $overrideTaxRate !== null ? max(0, $overrideTaxRate) : (float) Setting::getValue('tax_rate', 0);
        $taxAmount = $taxRate > 0 ? round($taxableAmount * ($taxRate / 100), 2) : 0.0;
        $totalAmount = round($taxableAmount + $taxAmount, 2);
        $securityDeposit = round((float) $vehicle->security_deposit, 2);
        $includedMileage = $durationDays * (int) $vehicle->included_mileage_per_day;

        $snapshot = [
            'calculated_at' => now()->toIso8601String(),
            'currency' => currency_code(),
            'rate_tier' => $rateTier,
            'vehicle_daily_rate' => $dailyRate,
            'vehicle_weekly_rate' => $weeklyRate,
            'vehicle_monthly_rate' => $monthlyRate,
            'vehicle_hourly_rate' => $hourlyRate,
            'included_mileage_per_day' => (int) $vehicle->included_mileage_per_day,
            'included_mileage_total' => $includedMileage,
            'extra_km_rate' => (float) $vehicle->extra_km_rate,
            'late_return_hourly_rate' => (float) $vehicle->late_return_hourly_rate,
            'applied_seasons' => array_keys($appliedSeasons),
            'driver_daily_rate' => $driverDailyRate,
            'long_term_discount_percent' => $longTermPct,
            'weekend_surcharge_percent' => $weekendSurchargePct,
            'addons' => $addonLines,
            'tax_rate' => $taxRate,
        ];

        return [
            'duration_hours' => $durationHours,
            'duration_days' => $durationDays,
            'rate_tier' => $rateTier,
            'rental_amount' => $baseRental,
            'weekend_surcharge' => $weekendSurcharge,
            'seasonal_adjustment' => $seasonalAdjustment,
            'long_term_discount' => $longTermDiscount,
            'driver_charge' => $driverCharge,
            'delivery_charge' => $deliveryCharge,
            'collection_charge' => $collectionCharge,
            'addons_total' => $addonsTotal,
            'addon_lines' => $addonLines,
            'discount_amount' => $manualDiscount,
            'taxable_amount' => $taxableAmount,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'security_deposit' => $securityDeposit,
            'included_mileage' => $includedMileage,
            'pricing_snapshot' => $snapshot,
        ];
    }

    /**
     * Calculate return settlement charges (extra mileage, late return, fuel, damage).
     */
    public function calculateReturnCharges(
        Vehicle $vehicle,
        int $startingMileage,
        int $endingMileage,
        int $durationDays,
        Carbon $scheduledReturnAt,
        Carbon $actualReturnAt,
        float $fuelCharge = 0,
        float $damageCharge = 0,
        float $otherCharges = 0,
        ?array $snapshot = null
    ): array {
        $kmDriven = max(0, $endingMileage - $startingMileage);
        $perDayAllowance = (int) ($snapshot['included_mileage_per_day'] ?? $vehicle->included_mileage_per_day);
        $allowedKm = max(0, $durationDays * $perDayAllowance);
        $extraKm = max(0, $kmDriven - $allowedKm);
        $extraKmRate = (float) ($snapshot['extra_km_rate'] ?? $vehicle->extra_km_rate);
        $extraKmCharge = round($extraKm * $extraKmRate, 2);

        $graceMinutes = (int) Setting::getValue('late_return_grace_minutes', 60);
        $lateHours = 0.0;
        $lateCharge = 0.0;
        if ($actualReturnAt->gt($scheduledReturnAt)) {
            $lateMinutes = $scheduledReturnAt->diffInMinutes($actualReturnAt);
            if ($lateMinutes > $graceMinutes) {
                $lateHours = (float) ceil(($lateMinutes - $graceMinutes) / 60);
                $lateHourlyRate = (float) ($snapshot['late_return_hourly_rate'] ?? $vehicle->late_return_hourly_rate);
                $lateCharge = round($lateHours * $lateHourlyRate, 2);
            }
        }

        $fuelCharge = max(0, round($fuelCharge, 2));
        $damageCharge = max(0, round($damageCharge, 2));
        $otherCharges = max(0, round($otherCharges, 2));
        $totalAdditional = round($extraKmCharge + $lateCharge + $fuelCharge + $damageCharge + $otherCharges, 2);

        return [
            'km_driven' => $kmDriven,
            'allowed_km' => $allowedKm,
            'extra_km' => $extraKm,
            'extra_km_charge' => $extraKmCharge,
            'late_hours' => $lateHours,
            'late_return_charge' => $lateCharge,
            'fuel_charge' => $fuelCharge,
            'damage_charge' => $damageCharge,
            'other_charges' => $otherCharges,
            'total_additional_charges' => $totalAdditional,
        ];
    }
}
