@extends('pdf.layout')
@section('title', 'Return Report ' . $vehicleReturn->return_number)
@section('doc_title', 'VEHICLE RETURN & SETTLEMENT')
@section('doc_meta')
    Return #: <strong>{{ $vehicleReturn->return_number }}</strong><br>
    Returned: {{ $vehicleReturn->returned_at->format('d M Y H:i') }}
@endsection
@section('content')
<table class="grid-table">
    <tr><td style="width:25%;"><strong>Booking #:</strong></td><td>{{ $vehicleReturn->booking->booking_number }}</td><td style="width:25%;"><strong>Customer:</strong></td><td>{{ $vehicleReturn->booking->customer->full_name }}</td></tr>
    <tr><td><strong>Vehicle:</strong></td><td>{{ $vehicleReturn->vehicle->name }} ({{ $vehicleReturn->vehicle->registration_number }})</td><td><strong>Ending Mileage:</strong></td><td>{{ number_format($vehicleReturn->ending_mileage) }} km</td></tr>
    <tr><td><strong>Distance Driven:</strong></td><td>{{ number_format($vehicleReturn->km_driven) }} km (Allowed: {{ number_format($vehicleReturn->allowed_km) }} km)</td><td><strong>Fuel / Condition:</strong></td><td>{{ ucfirst(str_replace('_', ' ', $vehicleReturn->fuel_level)) }} / {{ ucfirst($vehicleReturn->overall_condition) }}</td></tr>
</table>
<h2>Settlement Charges</h2>
<table>
    <thead><tr><th>Charge Description</th><th class="right">Detail</th><th class="right">Amount</th></tr></thead>
    <tbody>
        <tr><td>Additional Mileage</td><td class="right">{{ $vehicleReturn->extra_km }} km</td><td class="right">{{ money($vehicleReturn->extra_km_charge) }}</td></tr>
        <tr><td>Late Return Fee</td><td class="right">{{ $vehicleReturn->late_hours }} hr(s)</td><td class="right">{{ money($vehicleReturn->late_return_charge) }}</td></tr>
        <tr><td>Fuel Charge</td><td class="right">—</td><td class="right">{{ money($vehicleReturn->fuel_charge) }}</td></tr>
        <tr><td>Damage Charge</td><td class="right">—</td><td class="right">{{ money($vehicleReturn->damage_charge) }}</td></tr>
        <tr><td>Other Charges</td><td class="right">—</td><td class="right">{{ money($vehicleReturn->other_charges) }}</td></tr>
        <tr class="total-row"><td colspan="2">Total Additional Charges</td><td class="right">{{ money($vehicleReturn->total_additional_charges) }}</td></tr>
        <tr><td colspan="2">Security Deposit Held</td><td class="right">{{ money($vehicleReturn->deposit_held) }}</td></tr>
        <tr><td colspan="2">Deposit Deducted</td><td class="right">- {{ money($vehicleReturn->deposit_deducted) }}</td></tr>
        <tr class="total-row"><td colspan="2">Deposit Refundable Balance</td><td class="right">{{ money($vehicleReturn->deposit_refundable) }}</td></tr>
    </tbody>
</table>
<h2>New Damages / Inspection Notes</h2>
<div class="box">{{ $vehicleReturn->new_damages_notes ?: 'Vehicle returned in satisfactory condition. No new damages noted.' }}</div>
<table class="sig-table">
    <tr><td><div class="sig-line">Customer Signature</div></td><td><div class="sig-line">Receiving Officer ({{ $vehicleReturn->staff->name }})</div></td></tr>
</table>
@endsection
