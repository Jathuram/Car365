<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\RentalAgreement;
use App\Models\VehicleDamage;
use App\Models\VehicleHandover;
use App\Models\VehicleInspection;
use App\Models\VehicleReturn;
use App\Services\AuditService;
use App\Services\BookingService;
use App\Services\InvoiceService;
use App\Services\NumberGenerator;
use App\Services\PricingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OperationsController extends Controller
{
    public function __construct(
        protected BookingService $bookingService,
        protected PricingService $pricingService,
        protected InvoiceService $invoiceService,
    ) {}

    // --- Rental Agreements ---
    public function agreements()
    {
        $agreements = RentalAgreement::with(['booking.customer', 'booking.vehicle', 'generator'])->latest()->paginate(15);
        return view('admin.agreements.index', compact('agreements'));
    }

    public function generateAgreement(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'terms_text' => ['nullable', 'string'],
            'customer_signature' => ['nullable', 'string'],
            'staff_signature' => ['nullable', 'string'],
        ]);

        $agreement = $this->bookingService->generateAgreement(
            $booking,
            $data['terms_text'] ?? null,
            $data['customer_signature'] ?? null,
            $data['staff_signature'] ?? null
        );

        return redirect()->route('admin.agreements.show', $agreement)->with('success', "Agreement {$agreement->agreement_number} generated.");
    }

    public function showAgreement(RentalAgreement $agreement)
    {
        $agreement->load(['booking.customer', 'booking.vehicle', 'booking.pickupBranch', 'booking.returnBranch', 'booking.addons', 'generator']);
        return view('admin.agreements.show', compact('agreement'));
    }

    public function signAgreement(Request $request, RentalAgreement $agreement)
    {
        $data = $request->validate([
            'customer_signature' => ['nullable', 'string'],
            'staff_signature' => ['nullable', 'string'],
        ]);
        $agreement->update([
            'customer_signature' => $data['customer_signature'] ?: $agreement->customer_signature,
            'staff_signature' => $data['staff_signature'] ?: $agreement->staff_signature,
            'signed_at' => now(),
        ]);
        AuditService::log('update', 'agreements', "Updated signatures on agreement {$agreement->agreement_number}", $agreement);
        return back()->with('success', 'Signatures saved to rental agreement.');
    }

    public function agreementPdf(RentalAgreement $agreement)
    {
        $agreement->load(['booking.customer', 'booking.vehicle', 'booking.pickupBranch', 'booking.returnBranch']);
        $pdf = Pdf::loadView('pdf.agreement', compact('agreement'));
        return $pdf->download($agreement->agreement_number . '.pdf');
    }

    // --- Vehicle Handover / Check-Out ---
    public function showHandoverForm(Booking $booking)
    {
        if ($booking->handover) {
            return redirect()->route('admin.handovers.pdf', $booking->handover);
        }
        $booking->load(['customer.documents', 'vehicle', 'securityDeposit', 'payments']);
        return view('admin.operations.handover', compact('booking'));
    }

    public function storeHandover(Request $request, Booking $booking)
    {
        if (!in_array($booking->status, ['confirmed', 'ready_for_pickup'], true)) {
            return back()->with('error', 'Booking must be confirmed or ready for pickup before handover.');
        }
        if ($booking->handover) {
            return back()->with('error', 'Handover has already been recorded for this booking.');
        }

        $data = $request->validate([
            'handover_at' => ['required', 'date'],
            'starting_mileage' => ['required', 'integer', 'min:0'],
            'fuel_level' => ['required', 'in:empty,quarter,half,three_quarter,full'],
            'overall_condition' => ['required', 'in:excellent,good,fair,poor'],
            'existing_damages_notes' => ['nullable', 'string', 'max:2000'],
            'accessories' => ['nullable', 'array'],
            'customer_acknowledged' => ['accepted'],
            'documents_verified' => ['accepted'],
            'payment_verified' => ['nullable', 'boolean'],
            'customer_signature' => ['nullable', 'string'],
            'staff_signature' => ['nullable', 'string'],
            'photos.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $handover = DB::transaction(function () use ($request, $booking, $data) {
            $photos = [];
            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $file) {
                    $photos[] = $file->store('inspections/handover/' . $booking->id, 'public');
                }
            }

            $handover = VehicleHandover::create([
                'handover_number' => NumberGenerator::next('HND', 'vehicle_handovers', 'handover_number'),
                'booking_id' => $booking->id,
                'vehicle_id' => $booking->vehicle_id,
                'staff_id' => Auth::id(),
                'handover_at' => Carbon::parse($data['handover_at']),
                'starting_mileage' => $data['starting_mileage'],
                'fuel_level' => $data['fuel_level'],
                'overall_condition' => $data['overall_condition'],
                'existing_damages_notes' => $data['existing_damages_notes'] ?? null,
                'accessories_checklist' => $data['accessories'] ?? [],
                'photos' => $photos,
                'customer_acknowledged' => true,
                'documents_verified' => true,
                'payment_verified' => $request->boolean('payment_verified'),
                'customer_signature' => $data['customer_signature'] ?? null,
                'staff_signature' => $data['staff_signature'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            VehicleInspection::create([
                'vehicle_id' => $booking->vehicle_id,
                'booking_id' => $booking->id,
                'stage' => 'handover',
                'inspected_by' => Auth::id(),
                'inspected_at' => $handover->handover_at,
                'exterior_status' => $data['overall_condition'],
                'interior_status' => $data['overall_condition'],
                'checklist' => $data['accessories'] ?? [],
                'notes' => $data['existing_damages_notes'] ?? null,
            ]);

            if (!empty($data['existing_damages_notes'])) {
                VehicleDamage::create([
                    'vehicle_id' => $booking->vehicle_id,
                    'booking_id' => $booking->id,
                    'handover_id' => $handover->id,
                    'reported_by' => Auth::id(),
                    'stage' => 'existing',
                    'location' => 'Exterior / Noted at Handover',
                    'severity' => 'minor',
                    'description' => $data['existing_damages_notes'],
                ]);
            }

            $booking->vehicle->update([
                'status' => 'rented',
                'current_mileage' => max($booking->vehicle->current_mileage, (int) $data['starting_mileage']),
            ]);

            $booking->update(['status' => 'active']);
            $booking->statusHistories()->create([
                'from_status' => $booking->getOriginal('status') ?: 'confirmed',
                'to_status' => 'active',
                'changed_by' => Auth::id(),
                'note' => "Vehicle handed over ({$handover->handover_number})",
                'created_at' => now(),
            ]);

            if ($booking->driverAssignment) {
                $booking->driverAssignment->update(['status' => 'started', 'actual_start_at' => $handover->handover_at, 'start_mileage' => $data['starting_mileage']]);
                $booking->driver?->update(['status' => 'on_trip']);
            }

            AuditService::log('handover', 'operations', "Processed handover {$handover->handover_number} for {$booking->booking_number}", $handover);

            return $handover;
        });

        return redirect()->route('admin.bookings.show', $booking)->with('success', "Vehicle handover {$handover->handover_number} completed. Booking is now ACTIVE.");
    }

    public function handoverPdf(VehicleHandover $handover)
    {
        $handover->load(['booking.customer', 'booking.pickupBranch', 'vehicle', 'staff']);
        $pdf = Pdf::loadView('pdf.handover', compact('handover'));
        return $pdf->download($handover->handover_number . '.pdf');
    }

    // --- Vehicle Return / Check-In ---
    public function showReturnForm(Booking $booking)
    {
        if ($booking->vehicleReturn) {
            return redirect()->route('admin.returns.pdf', $booking->vehicleReturn);
        }
        $booking->load(['customer', 'vehicle', 'handover', 'securityDeposit', 'payments']);
        $startMileage = $booking->handover?->starting_mileage ?? $booking->vehicle->current_mileage;
        return view('admin.operations.return', compact('booking', 'startMileage'));
    }

    public function previewReturn(Request $request, Booking $booking)
    {
        $startMileage = (int) ($booking->handover?->starting_mileage ?? $booking->vehicle->current_mileage);
        $data = $request->validate([
            'returned_at' => ['required', 'date'],
            'ending_mileage' => ['required', 'integer', 'min:0'],
            'fuel_charge' => ['nullable', 'numeric', 'min:0'],
            'damage_charge' => ['nullable', 'numeric', 'min:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
        ]);

        $charges = $this->pricingService->calculateReturnCharges(
            $booking->vehicle,
            $startMileage,
            max($startMileage, (int) $data['ending_mileage']),
            (int) $booking->duration_days,
            $booking->return_at,
            Carbon::parse($data['returned_at']),
            (float) ($data['fuel_charge'] ?? 0),
            (float) ($data['damage_charge'] ?? 0),
            (float) ($data['other_charges'] ?? 0),
            $booking->pricing_snapshot
        );
        $depositHeld = (float) ($booking->securityDeposit?->available_to_refund ?? 0);
        $deducted = min($depositHeld, $charges['total_additional_charges']);
        $refundable = max(0, round($depositHeld - $deducted, 2));

        return response()->json([
            'charges' => $charges,
            'deposit_held' => $depositHeld,
            'deposit_deducted' => $deducted,
            'deposit_refundable' => $refundable,
        ]);
    }

    public function storeReturn(Request $request, Booking $booking)
    {
        if ($booking->status !== 'active') {
            return back()->with('error', 'Only active bookings can be checked in.');
        }
        if ($booking->vehicleReturn) {
            return back()->with('error', 'Return already recorded for this booking.');
        }

        $startMileage = (int) ($booking->handover?->starting_mileage ?? $booking->vehicle->current_mileage);

        $data = $request->validate([
            'returned_at' => ['required', 'date'],
            'ending_mileage' => ['required', 'integer', 'min:' . $startMileage],
            'fuel_level' => ['required', 'in:empty,quarter,half,three_quarter,full'],
            'overall_condition' => ['required', 'in:excellent,good,fair,poor'],
            'new_damages_notes' => ['nullable', 'string', 'max:2000'],
            'accessories' => ['nullable', 'array'],
            'fuel_charge' => ['nullable', 'numeric', 'min:0'],
            'damage_charge' => ['nullable', 'numeric', 'min:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'deposit_deducted' => ['nullable', 'numeric', 'min:0'],
            'next_vehicle_status' => ['required', 'in:available,maintenance'],
            'photos.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $return = DB::transaction(function () use ($request, $booking, $data, $startMileage) {
            $returnedAt = Carbon::parse($data['returned_at']);
            $charges = $this->pricingService->calculateReturnCharges(
                $booking->vehicle,
                $startMileage,
                (int) $data['ending_mileage'],
                (int) $booking->duration_days,
                $booking->return_at,
                $returnedAt,
                (float) ($data['fuel_charge'] ?? 0),
                (float) ($data['damage_charge'] ?? 0),
                (float) ($data['other_charges'] ?? 0),
                $booking->pricing_snapshot
            );

            $deposit = $booking->securityDeposit;
            $depositHeld = (float) ($deposit?->available_to_refund ?? 0);
            $requestedDeduction = isset($data['deposit_deducted'])
                ? (float) $data['deposit_deducted']
                : min($depositHeld, $charges['total_additional_charges']);
            $depositDeducted = min($depositHeld, max(0, round($requestedDeduction, 2)));
            $depositRefundable = max(0, round($depositHeld - $depositDeducted, 2));

            $photos = [];
            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $file) {
                    $photos[] = $file->store('inspections/return/' . $booking->id, 'public');
                }
            }

            $ret = VehicleReturn::create([
                'return_number' => NumberGenerator::next('RET', 'vehicle_returns', 'return_number'),
                'booking_id' => $booking->id,
                'vehicle_id' => $booking->vehicle_id,
                'staff_id' => Auth::id(),
                'returned_at' => $returnedAt,
                'ending_mileage' => $data['ending_mileage'],
                'fuel_level' => $data['fuel_level'],
                'overall_condition' => $data['overall_condition'],
                'new_damages_notes' => $data['new_damages_notes'] ?? null,
                'accessories_checklist' => $data['accessories'] ?? [],
                'photos' => $photos,
                'km_driven' => $charges['km_driven'],
                'allowed_km' => $charges['allowed_km'],
                'extra_km' => $charges['extra_km'],
                'extra_km_charge' => $charges['extra_km_charge'],
                'late_hours' => $charges['late_hours'],
                'late_return_charge' => $charges['late_return_charge'],
                'fuel_charge' => $charges['fuel_charge'],
                'damage_charge' => $charges['damage_charge'],
                'other_charges' => $charges['other_charges'],
                'total_additional_charges' => $charges['total_additional_charges'],
                'deposit_held' => $depositHeld,
                'deposit_deducted' => $depositDeducted,
                'deposit_refundable' => $depositRefundable,
                'next_vehicle_status' => $data['next_vehicle_status'],
                'notes' => $data['notes'] ?? null,
            ]);

            if (!empty($data['new_damages_notes'])) {
                VehicleDamage::create([
                    'vehicle_id' => $booking->vehicle_id,
                    'booking_id' => $booking->id,
                    'return_id' => $ret->id,
                    'reported_by' => Auth::id(),
                    'stage' => 'new',
                    'location' => 'Reported on Return Inspection',
                    'severity' => (float) ($data['damage_charge'] ?? 0) > 25000 ? 'major' : 'moderate',
                    'description' => $data['new_damages_notes'],
                    'estimated_cost' => (float) ($data['damage_charge'] ?? 0),
                ]);
            }

            if ($deposit && $depositDeducted > 0) {
                $newDeducted = (float) $deposit->deducted_amount + $depositDeducted;
                $deposit->update([
                    'deducted_amount' => $newDeducted,
                    'status' => ($deposit->collected_amount - $newDeducted - $deposit->refunded_amount) <= 0.01 ? 'forfeited' : 'held',
                ]);
            }

            $booking->update([
                'actual_return_at' => $returnedAt,
                'extra_charges_total' => $charges['total_additional_charges'],
                'status' => 'completed',
            ]);
            $booking->recalculateFinancials();
            $this->invoiceService->syncRentalInvoice($booking, 'final');

            $booking->vehicle->update([
                'current_mileage' => max($booking->vehicle->current_mileage, (int) $data['ending_mileage']),
                'status' => $data['next_vehicle_status'],
                'branch_id' => $booking->return_branch_id,
            ]);

            if ($booking->driverAssignment) {
                $booking->driverAssignment->update(['status' => 'completed', 'actual_end_at' => $returnedAt, 'end_mileage' => $data['ending_mileage']]);
                $booking->driver?->update(['status' => 'available']);
            }

            $booking->statusHistories()->create([
                'from_status' => 'active',
                'to_status' => 'completed',
                'changed_by' => Auth::id(),
                'note' => "Vehicle returned ({$ret->return_number}). Extra charges: " . money($charges['total_additional_charges']),
                'created_at' => now(),
            ]);

            AuditService::log('return', 'operations', "Processed return {$ret->return_number} for {$booking->booking_number}", $ret);

            return $ret;
        });

        return redirect()->route('admin.bookings.show', $booking)->with('success', "Vehicle return {$return->return_number} completed and final invoice generated.");
    }

    public function returnPdf(VehicleReturn $vehicleReturn)
    {
        $vehicleReturn->load(['booking.customer', 'booking.returnBranch', 'vehicle', 'staff']);
        $pdf = Pdf::loadView('pdf.return', compact('vehicleReturn'));
        return $pdf->download($vehicleReturn->return_number . '.pdf');
    }
}
