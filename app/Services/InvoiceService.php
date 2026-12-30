<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Invoice;
use Illuminate\Support\Facades\Auth;

class InvoiceService
{
    public function syncRentalInvoice(Booking $booking, string $type = 'rental'): Invoice
    {
        $booking->loadMissing(['vehicle', 'addons', 'vehicleReturn']);

        $invoice = $booking->invoices()->where('type', $type)->where('status', '!=', 'void')->first();
        if (!$invoice) {
            $invoice = Invoice::create([
                'invoice_number' => NumberGenerator::next('INV', 'invoices', 'invoice_number'),
                'booking_id' => $booking->id,
                'customer_id' => $booking->customer_id,
                'branch_id' => $booking->pickup_branch_id,
                'type' => $type,
                'issue_date' => now()->toDateString(),
                'due_date' => $booking->pickup_at?->toDateString(),
                'created_by' => Auth::id(),
            ]);
        } else {
            $invoice->items()->delete();
        }

        $items = [];
        $items[] = [
            'description' => "Vehicle Rental: {$booking->vehicle->name} ({$booking->vehicle->registration_number}) — {$booking->duration_days} day(s)",
            'category' => 'rental',
            'quantity' => 1,
            'unit_price' => (float) $booking->rental_amount,
            'line_total' => (float) $booking->rental_amount,
        ];

        if ((float) $booking->seasonal_adjustment != 0) {
            $items[] = [
                'description' => 'Seasonal Rate Adjustment',
                'category' => 'surcharge',
                'quantity' => 1,
                'unit_price' => (float) $booking->seasonal_adjustment,
                'line_total' => (float) $booking->seasonal_adjustment,
            ];
        }
        if ((float) $booking->weekend_surcharge > 0) {
            $items[] = [
                'description' => 'Weekend Surcharge',
                'category' => 'surcharge',
                'quantity' => 1,
                'unit_price' => (float) $booking->weekend_surcharge,
                'line_total' => (float) $booking->weekend_surcharge,
            ];
        }
        if ((float) $booking->driver_charge > 0) {
            $items[] = [
                'description' => "Chauffeur / Driver Service ({$booking->duration_days} day(s))",
                'category' => 'driver',
                'quantity' => 1,
                'unit_price' => (float) $booking->driver_charge,
                'line_total' => (float) $booking->driver_charge,
            ];
        }
        if ((float) $booking->delivery_charge > 0) {
            $items[] = [
                'description' => 'Vehicle Delivery Charge',
                'category' => 'delivery',
                'quantity' => 1,
                'unit_price' => (float) $booking->delivery_charge,
                'line_total' => (float) $booking->delivery_charge,
            ];
        }
        if ((float) $booking->collection_charge > 0) {
            $items[] = [
                'description' => 'Vehicle Collection Charge',
                'category' => 'delivery',
                'quantity' => 1,
                'unit_price' => (float) $booking->collection_charge,
                'line_total' => (float) $booking->collection_charge,
            ];
        }
        foreach ($booking->addons as $addon) {
            $items[] = [
                'description' => "Add-on: {$addon->name} ({$addon->quantity}x)",
                'category' => 'addon',
                'quantity' => (float) $addon->quantity,
                'unit_price' => (float) $addon->unit_price,
                'line_total' => (float) $addon->total_price,
            ];
        }

        if ($booking->vehicleReturn) {
            $ret = $booking->vehicleReturn;
            if ((float) $ret->extra_km_charge > 0) {
                $items[] = [
                    'description' => "Additional Mileage ({$ret->extra_km} km)",
                    'category' => 'extra_charge',
                    'quantity' => (float) $ret->extra_km,
                    'unit_price' => $ret->extra_km > 0 ? round((float) $ret->extra_km_charge / $ret->extra_km, 2) : 0,
                    'line_total' => (float) $ret->extra_km_charge,
                ];
            }
            if ((float) $ret->late_return_charge > 0) {
                $items[] = [
                    'description' => "Late Return Charge ({$ret->late_hours} hr(s))",
                    'category' => 'extra_charge',
                    'quantity' => (float) $ret->late_hours,
                    'unit_price' => $ret->late_hours > 0 ? round((float) $ret->late_return_charge / $ret->late_hours, 2) : 0,
                    'line_total' => (float) $ret->late_return_charge,
                ];
            }
            if ((float) $ret->fuel_charge > 0) {
                $items[] = [
                    'description' => 'Fuel Refill Charge',
                    'category' => 'extra_charge',
                    'quantity' => 1,
                    'unit_price' => (float) $ret->fuel_charge,
                    'line_total' => (float) $ret->fuel_charge,
                ];
            }
            if ((float) $ret->damage_charge > 0) {
                $items[] = [
                    'description' => 'Damage Repair Assessment',
                    'category' => 'extra_charge',
                    'quantity' => 1,
                    'unit_price' => (float) $ret->damage_charge,
                    'line_total' => (float) $ret->damage_charge,
                ];
            }
            if ((float) $ret->other_charges > 0) {
                $items[] = [
                    'description' => 'Other Settlement Charges',
                    'category' => 'extra_charge',
                    'quantity' => 1,
                    'unit_price' => (float) $ret->other_charges,
                    'line_total' => (float) $ret->other_charges,
                ];
            }
        }

        $subtotal = 0.0;
        foreach ($items as $item) {
            $invoice->items()->create($item);
            $subtotal += (float) $item['line_total'];
        }

        $discount = round((float) $booking->long_term_discount + (float) $booking->discount_amount, 2);
        $taxAmount = (float) $booking->tax_amount;
        $total = round(max(0, $subtotal - $discount) + $taxAmount, 2);

        $paid = (float) $booking->payments()
            ->where('status', 'completed')
            ->where('payment_type', '!=', 'deposit')
            ->sum('amount');

        $balance = max(0, round($total - $paid, 2));
        $status = $balance <= 0.01 ? 'paid' : ($paid > 0 ? 'partially_paid' : 'unpaid');

        $invoice->update([
            'subtotal' => round($subtotal, 2),
            'discount_amount' => $discount,
            'tax_rate' => (float) $booking->tax_rate,
            'tax_amount' => $taxAmount,
            'total_amount' => $total,
            'paid_amount' => round($paid, 2),
            'balance_amount' => $balance,
            'deposit_note_amount' => (float) $booking->security_deposit,
            'status' => $status,
        ]);

        return $invoice->fresh('items');
    }
}
