@extends('pdf.layout')
@section('title', 'Rental Agreement ' . $agreement->agreement_number)
@section('doc_title', 'VEHICLE RENTAL AGREEMENT')
@section('doc_meta')
    Agreement #: <strong>{{ $agreement->agreement_number }}</strong> (v{{ $agreement->version }})<br>
    Booking #: {{ $agreement->booking->booking_number }}<br>
    Date: {{ $agreement->created_at->format('d M Y') }}
@endsection
@section('content')
@php $b = $agreement->booking; @endphp
<h2>1. Hirer / Customer Information</h2>
<table class="grid-table">
    <tr><td style="width:25%;"><strong>Full Name:</strong></td><td style="width:25%;">{{ $b->customer->full_name }}</td><td style="width:25%;"><strong>ID ({{ strtoupper($b->customer->id_type) }}):</strong></td><td style="width:25%;">{{ $b->customer->id_number }}</td></tr>
    <tr><td><strong>Driving Licence:</strong></td><td>{{ $b->customer->driving_licence_no ?? 'N/A' }}</td><td><strong>Phone:</strong></td><td>{{ $b->customer->phone }}</td></tr>
    <tr><td><strong>Email:</strong></td><td>{{ $b->customer->email }}</td><td><strong>Address:</strong></td><td>{{ $b->customer->address ?? $b->customer->city }}</td></tr>
</table>
<h2>2. Vehicle Information</h2>
<table class="grid-table">
    <tr><td style="width:25%;"><strong>Vehicle:</strong></td><td style="width:25%;">{{ $b->vehicle->name }}</td><td style="width:25%;"><strong>Registration #:</strong></td><td style="width:25%;">{{ $b->vehicle->registration_number }}</td></tr>
    <tr><td><strong>Make / Model / Year:</strong></td><td>{{ $b->vehicle->brand }} {{ $b->vehicle->model }} ({{ $b->vehicle->year }})</td><td><strong>Color / Chassis:</strong></td><td>{{ $b->vehicle->color }} / {{ $b->vehicle->chassis_number }}</td></tr>
    <tr><td><strong>Mileage Allowance:</strong></td><td>{{ $b->duration_days * $b->vehicle->included_mileage_per_day }} km ({{ $b->vehicle->included_mileage_per_day }} km/day)</td><td><strong>Extra Km Rate:</strong></td><td>{{ money($b->vehicle->extra_km_rate) }} / km</td></tr>
</table>
<h2>3. Rental Period & Charges</h2>
<table class="grid-table">
    <tr><td style="width:25%;"><strong>Pickup:</strong></td><td style="width:25%;">{{ $b->pickup_at->format('d M Y H:i') }} ({{ $b->pickupBranch->name }})</td><td style="width:25%;"><strong>Return Due:</strong></td><td style="width:25%;">{{ $b->return_at->format('d M Y H:i') }} ({{ $b->returnBranch->name }})</td></tr>
    <tr><td><strong>Rental Type:</strong></td><td>{{ ucfirst(str_replace('_', ' ', $b->rental_type)) }}</td><td><strong>Duration:</strong></td><td>{{ $b->duration_days }} day(s) / {{ $b->duration_hours }} hr(s)</td></tr>
    <tr><td><strong>Total Rental Charges:</strong></td><td><strong>{{ money($b->total_amount) }}</strong></td><td><strong>Refundable Deposit:</strong></td><td><strong>{{ money($b->security_deposit) }}</strong></td></tr>
</table>
<h2>4. Terms & Conditions</h2>
<div class="box" style="white-space: pre-line; font-size: 9.5px; line-height: 1.45;">{{ $agreement->terms_text }}</div>
<table class="sig-table">
    <tr>
        <td>
            @if($agreement->customer_signature)<div style="margin-bottom:4px; font-style:italic; font-size:13px;">{{ $agreement->customer_signature }}</div>@endif
            <div class="sig-line">Customer Signature ({{ $b->customer->full_name }})</div>
        </td>
        <td>
            @if($agreement->staff_signature)<div style="margin-bottom:4px; font-style:italic; font-size:13px;">{{ $agreement->staff_signature }}</div>@endif
            <div class="sig-line">Authorized Officer Signature</div>
        </td>
    </tr>
</table>
@endsection
