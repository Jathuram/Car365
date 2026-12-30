@extends('pdf.layout')
@section('title', 'Handover Report ' . $handover->handover_number)
@section('doc_title', 'VEHICLE HANDOVER REPORT')
@section('doc_meta')
    Handover #: <strong>{{ $handover->handover_number }}</strong><br>
    Date: {{ $handover->handover_at->format('d M Y H:i') }}
@endsection
@section('content')
<table class="grid-table">
    <tr><td style="width:25%;"><strong>Booking #:</strong></td><td>{{ $handover->booking->booking_number }}</td><td style="width:25%;"><strong>Customer:</strong></td><td>{{ $handover->booking->customer->full_name }}</td></tr>
    <tr><td><strong>Vehicle:</strong></td><td>{{ $handover->vehicle->name }} ({{ $handover->vehicle->registration_number }})</td><td><strong>Branch:</strong></td><td>{{ $handover->booking->pickupBranch->name }}</td></tr>
    <tr><td><strong>Starting Mileage:</strong></td><td>{{ number_format($handover->starting_mileage) }} km</td><td><strong>Fuel Level:</strong></td><td>{{ ucfirst(str_replace('_', ' ', $handover->fuel_level)) }}</td></tr>
    <tr><td><strong>Condition:</strong></td><td>{{ ucfirst($handover->overall_condition) }}</td><td><strong>Officer:</strong></td><td>{{ $handover->staff->name }}</td></tr>
</table>
<h2>Accessories Checklist</h2>
<div class="box">
    @foreach(($handover->accessories_checklist ?? []) as $key => $val)
        <span style="display:inline-block; width:30%; margin-bottom:4px;">[{{ $val ? 'X' : ' ' }}] {{ ucfirst(str_replace('_', ' ', $key)) }}</span>
    @endforeach
</div>
<h2>Existing Damages & Notes</h2>
<div class="box">{{ $handover->existing_damages_notes ?: 'No pre-existing damage noted at handover.' }}</div>
<table class="sig-table">
    <tr><td><div class="sig-line">Customer Acknowledgement</div></td><td><div class="sig-line">Handover Officer ({{ $handover->staff->name }})</div></td></tr>
</table>
@endsection
