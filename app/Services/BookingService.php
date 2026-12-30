<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\DriverAssignment;
use App\Models\RentalAgreement;
use App\Models\SecurityDeposit;
use App\Models\Setting;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        protected PricingService $pricingService,
        protected AvailabilityService $availabilityService,
        protected InvoiceService $invoiceService,
    ) {}

    public function createBooking(array $data): Booking
    {
        return DB::transaction(function () use ($data) {
            $pickupAt = Carbon::parse($data['pickup_at']);
            $returnAt = Carbon::parse($data['return_at']);

            if ($returnAt->lessThanOrEqualTo($pickupAt)) {
                throw ValidationException::withMessages(['return_at' => 'Return date & time must be after pickup date & time.']);
            }

            $customer = Customer::findOrFail($data['customer_id']);
            if ($customer->is_restricted) {
                throw ValidationException::withMessages([
                    'customer_id' => 'This customer is restricted from new bookings: ' . ($customer->restriction_reason ?: 'Please contact manager.'),
                ]);
            }

            // Lock vehicle row to prevent race-condition double bookings
            $vehicle = Vehicle::whereKey($data['vehicle_id'])->lockForUpdate()->firstOrFail();

            if (!$this->availabilityService->isVehicleAvailable($vehicle->id, $pickupAt, $returnAt, null, true)) {
                $reason = $this->availabilityService->getVehicleConflictReason($vehicle->id, $pickupAt, $returnAt)
                    ?? 'Vehicle is not available for the selected date and time range.';
                throw ValidationException::withMessages(['vehicle_id' => $reason]);
            }

            $rentalType = $data['rental_type'] ?? 'self_drive';
            $driver = null;
            if (!empty($data['driver_id']) && $rentalType === 'chauffeur') {
                $driver = Driver::whereKey($data['driver_id'])->lockForUpdate()->firstOrFail();
                if (!$this->availabilityService->isDriverAvailable($driver->id, $pickupAt, $returnAt, null, true)) {
                    throw ValidationException::withMessages(['driver_id' => "Driver {$driver->full_name} is already assigned during the selected period or licence expired."]);
                }
            }

            $quote = $this->pricingService->calculate(
                $vehicle,
                $pickupAt,
                $returnAt,
                $rentalType,
                $driver,
                $data['addons'] ?? [],
                (float) ($data['delivery_charge'] ?? 0),
                (float) ($data['collection_charge'] ?? 0),
                (float) ($data['discount_amount'] ?? 0)
            );

            $status = $data['status'] ?? 'pending';
            $booking = Booking::create([
                'booking_number' => NumberGenerator::next('BK', 'bookings', 'booking_number'),
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'pickup_branch_id' => $data['pickup_branch_id'] ?? $vehicle->branch_id,
                'return_branch_id' => $data['return_branch_id'] ?? ($data['pickup_branch_id'] ?? $vehicle->branch_id),
                'driver_id' => $driver?->id,
                'created_by' => Auth::id(),
                'booking_source' => $data['booking_source'] ?? 'counter',
                'rental_type' => $rentalType,
                'pickup_at' => $pickupAt,
                'return_at' => $returnAt,
                'duration_hours' => $quote['duration_hours'],
                'duration_days' => $quote['duration_days'],
                'rental_amount' => $quote['rental_amount'],
                'weekend_surcharge' => $quote['weekend_surcharge'],
                'seasonal_adjustment' => $quote['seasonal_adjustment'],
                'long_term_discount' => $quote['long_term_discount'],
                'driver_charge' => $quote['driver_charge'],
                'delivery_charge' => $quote['delivery_charge'],
                'collection_charge' => $quote['collection_charge'],
                'addons_total' => $quote['addons_total'],
                'discount_amount' => $quote['discount_amount'],
                'discount_reason' => $data['discount_reason'] ?? null,
                'taxable_amount' => $quote['taxable_amount'],
                'tax_rate' => $quote['tax_rate'],
                'tax_amount' => $quote['tax_amount'],
                'total_amount' => $quote['total_amount'],
                'security_deposit' => $quote['security_deposit'],
                'extra_charges_total' => 0,
                'grand_total' => $quote['total_amount'],
                'paid_amount' => 0,
                'balance_amount' => $quote['total_amount'],
                'pricing_snapshot' => $quote['pricing_snapshot'],
                'status' => $status,
                'pickup_location' => $data['pickup_location'] ?? null,
                'dropoff_location' => $data['dropoff_location'] ?? null,
                'notes' => $data['notes'] ?? null,
                'special_requests' => $data['special_requests'] ?? null,
            ]);

            foreach ($quote['addon_lines'] as $line) {
                $booking->addons()->create($line);
            }

            SecurityDeposit::create([
                'booking_id' => $booking->id,
                'customer_id' => $customer->id,
                'branch_id' => $booking->pickup_branch_id,
                'required_amount' => $booking->security_deposit,
                'collected_amount' => 0,
                'deducted_amount' => 0,
                'refunded_amount' => 0,
                'status' => $booking->security_deposit > 0 ? 'pending' : 'refunded',
            ]);

            if ($driver) {
                DriverAssignment::create([
                    'driver_id' => $driver->id,
                    'booking_id' => $booking->id,
                    'vehicle_id' => $vehicle->id,
                    'start_at' => $pickupAt,
                    'end_at' => $returnAt,
                    'allowance_amount' => round((float) $driver->allowance_per_day * $quote['duration_days'], 2),
                    'status' => 'assigned',
                ]);
            }

            $booking->statusHistories()->create([
                'from_status' => null,
                'to_status' => $status,
                'changed_by' => Auth::id(),
                'note' => 'Booking created via ' . $booking->booking_source,
                'created_at' => now(),
            ]);

            if ($status === 'confirmed' && $vehicle->status === 'available' && $pickupAt->isToday()) {
                $vehicle->update(['status' => 'reserved']);
            }

            // Create initial rental invoice
            $this->invoiceService->syncRentalInvoice($booking);

            AuditService::log('create', 'bookings', "Created booking {$booking->booking_number} for {$customer->full_name}", $booking, null, [
                'vehicle_id' => $vehicle->id,
                'total_amount' => $booking->total_amount,
                'status' => $status,
            ]);

            NotificationService::notifyBookingEvent($booking, 'booking_created');

            return $booking->fresh(['customer', 'vehicle', 'pickupBranch', 'returnBranch', 'driver', 'addons', 'securityDeposit']);
        });
    }

    public function updateStatus(Booking $booking, string $newStatus, ?string $note = null): Booking
    {
        return DB::transaction(function () use ($booking, $newStatus, $note) {
            $oldStatus = $booking->status;
            if ($oldStatus === $newStatus) {
                return $booking;
            }

            $allowed = [
                'pending' => ['confirmed', 'cancelled', 'no_show'],
                'confirmed' => ['ready_for_pickup', 'active', 'cancelled', 'no_show'],
                'ready_for_pickup' => ['active', 'cancelled', 'no_show'],
                'active' => ['completed'],
                'completed' => [],
                'cancelled' => [],
                'no_show' => [],
            ];

            if (!in_array($newStatus, $allowed[$oldStatus] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot transition booking from '{$oldStatus}' to '{$newStatus}'.",
                ]);
            }

            $updates = ['status' => $newStatus];
            if ($newStatus === 'cancelled') {
                $updates['cancelled_at'] = now();
                $updates['cancelled_by'] = Auth::id();
                $updates['cancellation_reason'] = $note;
            }

            $booking->update($updates);

            $booking->statusHistories()->create([
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'changed_by' => Auth::id(),
                'note' => $note ?: "Status changed from {$oldStatus} to {$newStatus}",
                'created_at' => now(),
            ]);

            $vehicle = $booking->vehicle()->lockForUpdate()->first();
            if ($newStatus === 'confirmed' || $newStatus === 'ready_for_pickup') {
                if ($vehicle && $vehicle->status === 'available' && $booking->pickup_at->lessThanOrEqualTo(now()->addDay())) {
                    $vehicle->update(['status' => 'reserved']);
                }
            } elseif (in_array($newStatus, ['cancelled', 'no_show'], true)) {
                if ($booking->driverAssignment) {
                    $booking->driverAssignment->update(['status' => 'cancelled']);
                }
                if ($vehicle && $vehicle->status === 'reserved') {
                    $vehicle->update(['status' => 'available']);
                }
                $booking->invoices()->where('status', 'unpaid')->update(['status' => 'void']);
            }

            AuditService::log('status_change', 'bookings', "Booking {$booking->booking_number} changed {$oldStatus} -> {$newStatus}", $booking, ['status' => $oldStatus], ['status' => $newStatus, 'note' => $note]);

            NotificationService::notifyBookingEvent($booking, 'booking_' . $newStatus);

            return $booking->fresh();
        });
    }

    public function extendOrReschedule(Booking $booking, Carbon $newPickupAt, Carbon $newReturnAt, ?string $note = null): Booking
    {
        return DB::transaction(function () use ($booking, $newPickupAt, $newReturnAt, $note) {
            if (in_array($booking->status, ['completed', 'cancelled', 'no_show'], true)) {
                throw ValidationException::withMessages(['return_at' => 'Cannot modify a closed booking.']);
            }
            if ($newReturnAt->lessThanOrEqualTo($newPickupAt)) {
                throw ValidationException::withMessages(['return_at' => 'New return date must be after pickup date.']);
            }

            $vehicle = $booking->vehicle()->lockForUpdate()->firstOrFail();

            if (!$this->availabilityService->isVehicleAvailable($vehicle->id, $newPickupAt, $newReturnAt, $booking->id, true)) {
                $reason = $this->availabilityService->getVehicleConflictReason($vehicle->id, $newPickupAt, $newReturnAt, $booking->id)
                    ?? 'Vehicle is not available for the new dates.';
                throw ValidationException::withMessages(['return_at' => $reason]);
            }

            if ($booking->driver_id && !$this->availabilityService->isDriverAvailable($booking->driver_id, $newPickupAt, $newReturnAt, $booking->id, true)) {
                throw ValidationException::withMessages(['return_at' => 'Assigned driver is not available for the new dates.']);
            }

            $old = ['pickup_at' => $booking->pickup_at->toDateTimeString(), 'return_at' => $booking->return_at->toDateTimeString(), 'total_amount' => $booking->total_amount];

            $addonInputs = $booking->addons->map(fn ($a) => ['id' => $a->addon_id, 'quantity' => $a->quantity])->toArray();
            $quote = $this->pricingService->calculate(
                $vehicle,
                $newPickupAt,
                $newReturnAt,
                $booking->rental_type,
                $booking->driver,
                $addonInputs,
                (float) $booking->delivery_charge,
                (float) $booking->collection_charge,
                (float) $booking->discount_amount,
                (float) $booking->tax_rate
            );

            $booking->update([
                'pickup_at' => $newPickupAt,
                'return_at' => $newReturnAt,
                'duration_hours' => $quote['duration_hours'],
                'duration_days' => $quote['duration_days'],
                'rental_amount' => $quote['rental_amount'],
                'weekend_surcharge' => $quote['weekend_surcharge'],
                'seasonal_adjustment' => $quote['seasonal_adjustment'],
                'long_term_discount' => $quote['long_term_discount'],
                'driver_charge' => $quote['driver_charge'],
                'addons_total' => $quote['addons_total'],
                'taxable_amount' => $quote['taxable_amount'],
                'tax_amount' => $quote['tax_amount'],
                'total_amount' => $quote['total_amount'],
                'pricing_snapshot' => $quote['pricing_snapshot'],
                'extension_requested_at' => null,
                'requested_return_at' => null,
            ]);

            if ($booking->driverAssignment) {
                $booking->driverAssignment->update([
                    'start_at' => $newPickupAt,
                    'end_at' => $newReturnAt,
                    'allowance_amount' => round((float) $booking->driver->allowance_per_day * $quote['duration_days'], 2),
                ]);
            }

            $booking->recalculateFinancials();
            $this->invoiceService->syncRentalInvoice($booking);

            $booking->statusHistories()->create([
                'from_status' => $booking->status,
                'to_status' => $booking->status,
                'changed_by' => Auth::id(),
                'note' => $note ?: "Updated schedule to {$newPickupAt->format('d M Y H:i')} – {$newReturnAt->format('d M Y H:i')}",
                'created_at' => now(),
            ]);

            AuditService::log('update', 'bookings', "Rescheduled/extended booking {$booking->booking_number}", $booking, $old, [
                'pickup_at' => $newPickupAt->toDateTimeString(),
                'return_at' => $newReturnAt->toDateTimeString(),
                'total_amount' => $booking->total_amount,
            ]);

            NotificationService::notifyBookingEvent($booking, 'booking_extended');

            return $booking->fresh();
        });
    }

    public function generateAgreement(Booking $booking, ?string $customTerms = null, ?string $customerSig = null, ?string $staffSig = null): RentalAgreement
    {
        $terms = $customTerms ?: (string) Setting::getValue('agreement_terms', $this->defaultTerms());
        $version = ((int) $booking->agreements()->max('version')) + 1;

        $agreement = RentalAgreement::create([
            'agreement_number' => NumberGenerator::next('AGR', 'rental_agreements', 'agreement_number'),
            'booking_id' => $booking->id,
            'template_snapshot' => json_encode([
                'company' => company_name(),
                'company_address' => setting('company_address'),
                'company_phone' => setting('company_phone'),
                'booking_number' => $booking->booking_number,
                'customer' => $booking->customer->only(['full_name', 'id_type', 'id_number', 'driving_licence_no', 'phone', 'email', 'address']),
                'vehicle' => $booking->vehicle->only(['name', 'registration_number', 'brand', 'model', 'year', 'color', 'chassis_number', 'current_mileage', 'included_mileage_per_day', 'extra_km_rate']),
                'pickup_at' => $booking->pickup_at->toDateTimeString(),
                'return_at' => $booking->return_at->toDateTimeString(),
                'total_amount' => $booking->total_amount,
                'security_deposit' => $booking->security_deposit,
            ]),
            'terms_text' => $terms,
            'customer_signature' => $customerSig,
            'staff_signature' => $staffSig,
            'signed_at' => ($customerSig || $staffSig) ? now() : null,
            'generated_by' => Auth::id(),
            'version' => $version,
        ]);

        AuditService::log('create', 'agreements', "Generated agreement {$agreement->agreement_number} for booking {$booking->booking_number}", $agreement);

        return $agreement;
    }

    protected function defaultTerms(): string
    {
        return implode("\n\n", [
            '1. AUTHORIZED DRIVERS: The rented vehicle shall only be driven by the hirer named in this agreement or the assigned company chauffeur. The hirer must hold a valid driving licence acceptable in Sri Lanka.',
            '2. RENTAL PERIOD & LATE RETURN: The vehicle must be returned on or before the agreed return date and time. A grace period applies; returns beyond the grace period incur hourly late return charges.',
            '3. MILEAGE ALLOWANCE: Additional kilometres driven beyond the included allowance will be charged at the agreed per-kilometre rate specified in this agreement.',
            '4. FUEL POLICY: The vehicle is handed over with a recorded fuel level and must be returned with the same fuel level. Refuelling shortfalls will be charged at prevailing market cost plus a service fee.',
            '5. SECURITY DEPOSIT: The refundable security deposit is held separately from rental charges and will be refunded after inspection upon safe return of the vehicle, less any applicable deductions for damages, fines, fuel, mileage, or overdue charges.',
            '6. INSURANCE & ACCIDENTS: In the event of an accident, theft, or breakdown, the hirer must notify the company immediately and obtain a police report where required. Reckless driving, driving under the influence, or unauthorized sub-leasing voids coverage.',
            '7. TRAFFIC FINES & PROHIBITED USES: All parking fees, tolls, and traffic violations incurred during the rental period are the sole responsibility of the hirer.',
        ]);
    }
}
