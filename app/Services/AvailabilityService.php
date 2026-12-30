<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\DriverAssignment;
use App\Models\MaintenanceRecord;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class AvailabilityService
{
    public function isVehicleAvailable(
        int $vehicleId,
        Carbon|string $pickupAt,
        Carbon|string $returnAt,
        ?int $excludeBookingId = null,
        bool $lock = false
    ): bool {
        $start = $pickupAt instanceof Carbon ? $pickupAt : Carbon::parse($pickupAt);
        $end = $returnAt instanceof Carbon ? $returnAt : Carbon::parse($returnAt);

        $vehicleQuery = Vehicle::whereKey($vehicleId);
        if ($lock) {
            $vehicleQuery->lockForUpdate();
        }
        $vehicle = $vehicleQuery->first();

        if (!$vehicle || in_array($vehicle->status, ['inactive', 'retired'], true)) {
            return false;
        }

        // Check overlapping blocking bookings
        $bookingQuery = Booking::query()
            ->where('vehicle_id', $vehicleId)
            ->whereIn('status', Booking::BLOCKING_STATUSES)
            ->where('pickup_at', '<', $end)
            ->where('return_at', '>', $start);

        if ($excludeBookingId) {
            $bookingQuery->where('id', '!=', $excludeBookingId);
        }
        if ($lock) {
            $bookingQuery->lockForUpdate();
        }
        if ($bookingQuery->exists()) {
            return false;
        }

        // Check overlapping scheduled/in-progress maintenance records that block bookings
        $maintQuery = MaintenanceRecord::query()
            ->where('vehicle_id', $vehicleId)
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->where('block_bookings', true)
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start);

        if ($lock) {
            $maintQuery->lockForUpdate();
        }
        if ($maintQuery->exists()) {
            return false;
        }

        return true;
    }

    public function getVehicleConflictReason(
        int $vehicleId,
        Carbon|string $pickupAt,
        Carbon|string $returnAt,
        ?int $excludeBookingId = null
    ): ?string {
        $start = $pickupAt instanceof Carbon ? $pickupAt : Carbon::parse($pickupAt);
        $end = $returnAt instanceof Carbon ? $returnAt : Carbon::parse($returnAt);

        $vehicle = Vehicle::find($vehicleId);
        if (!$vehicle) {
            return 'Selected vehicle was not found.';
        }
        if (in_array($vehicle->status, ['inactive', 'retired'], true)) {
            return "Vehicle {$vehicle->registration_number} is currently {$vehicle->status}.";
        }

        $conflictBooking = Booking::query()
            ->where('vehicle_id', $vehicleId)
            ->whereIn('status', Booking::BLOCKING_STATUSES)
            ->where('pickup_at', '<', $end)
            ->where('return_at', '>', $start)
            ->when($excludeBookingId, fn ($q) => $q->where('id', '!=', $excludeBookingId))
            ->first();

        if ($conflictBooking) {
            return "Vehicle is already reserved under booking {$conflictBooking->booking_number} ({$conflictBooking->pickup_at->format('d M Y H:i')} – {$conflictBooking->return_at->format('d M Y H:i')}).";
        }

        $conflictMaint = MaintenanceRecord::query()
            ->where('vehicle_id', $vehicleId)
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->where('block_bookings', true)
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->first();

        if ($conflictMaint) {
            return "Vehicle is scheduled for maintenance ({$conflictMaint->title}) during {$conflictMaint->start_at->format('d M Y')} – {$conflictMaint->end_at->format('d M Y')}.";
        }

        return null;
    }

    public function isDriverAvailable(
        int $driverId,
        Carbon|string $startAt,
        Carbon|string $endAt,
        ?int $excludeBookingId = null,
        bool $lock = false
    ): bool {
        $start = $startAt instanceof Carbon ? $startAt : Carbon::parse($startAt);
        $end = $endAt instanceof Carbon ? $endAt : Carbon::parse($endAt);

        $driverQuery = Driver::whereKey($driverId);
        if ($lock) {
            $driverQuery->lockForUpdate();
        }
        $driver = $driverQuery->first();

        if (!$driver || $driver->status === 'inactive') {
            return false;
        }
        if ($driver->licence_expiry && $driver->licence_expiry->lt($end->toDateString())) {
            return false;
        }

        $conflictQuery = DriverAssignment::query()
            ->where('driver_id', $driverId)
            ->whereIn('status', ['assigned', 'started'])
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start);

        if ($excludeBookingId) {
            $conflictQuery->where('booking_id', '!=', $excludeBookingId);
        }
        if ($lock) {
            $conflictQuery->lockForUpdate();
        }

        return !$conflictQuery->exists();
    }

    public function availableVehicles(
        Carbon|string $pickupAt,
        Carbon|string $returnAt,
        ?int $categoryId = null,
        ?int $branchId = null,
        ?string $transmission = null,
        ?string $fuelType = null,
        ?int $minSeats = null
    ): Collection {
        $start = $pickupAt instanceof Carbon ? $pickupAt : Carbon::parse($pickupAt);
        $end = $returnAt instanceof Carbon ? $returnAt : Carbon::parse($returnAt);

        $blockedByBooking = Booking::query()
            ->whereIn('status', Booking::BLOCKING_STATUSES)
            ->where('pickup_at', '<', $end)
            ->where('return_at', '>', $start)
            ->pluck('vehicle_id');

        $blockedByMaint = MaintenanceRecord::query()
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->where('block_bookings', true)
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->pluck('vehicle_id');

        $blockedIds = $blockedByBooking->merge($blockedByMaint)->unique()->values();

        return Vehicle::query()
            ->with(['category', 'branch', 'images'])
            ->rentable()
            ->when($blockedIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $blockedIds))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($transmission, fn ($q) => $q->where('transmission', $transmission))
            ->when($fuelType, fn ($q) => $q->where('fuel_type', $fuelType))
            ->when($minSeats, fn ($q) => $q->where('seats', '>=', $minSeats))
            ->orderBy('daily_rate')
            ->get();
    }

    public function availableDrivers(Carbon|string $startAt, Carbon|string $endAt, ?int $excludeBookingId = null): Collection
    {
        $start = $startAt instanceof Carbon ? $startAt : Carbon::parse($startAt);
        $end = $endAt instanceof Carbon ? $endAt : Carbon::parse($endAt);

        $busyDriverIds = DriverAssignment::query()
            ->whereIn('status', ['assigned', 'started'])
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->when($excludeBookingId, fn ($q) => $q->where('booking_id', '!=', $excludeBookingId))
            ->pluck('driver_id');

        return Driver::query()
            ->where('status', '!=', 'inactive')
            ->whereDate('licence_expiry', '>=', $end->toDateString())
            ->when($busyDriverIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $busyDriverIds))
            ->orderBy('full_name')
            ->get();
    }
}
