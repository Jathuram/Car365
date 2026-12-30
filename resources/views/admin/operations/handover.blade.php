@extends('layouts.admin')
@section('title', 'Vehicle Handover')
@section('header', 'Vehicle Handover / Check-Out — ' . $booking->booking_number)
@section('content')
<form method="POST" action="{{ route('admin.handovers.store', $booking) }}" enctype="multipart/form-data" class="card p-6 w-full space-y-5">
    @csrf
    <div class="rounded-lg bg-slate-50 p-4 border border-[#E5E7EB] text-sm flex flex-wrap justify-between gap-2">
        <span><strong>Vehicle:</strong> {{ $booking->vehicle->name }} ({{ $booking->vehicle->registration_number }})</span>
        <span><strong>Customer:</strong> {{ $booking->customer->full_name }} ({{ strtoupper($booking->customer->id_type) }}: {{ $booking->customer->id_number }})</span>
        <span><strong>Deposit Collected:</strong> {{ money($booking->securityDeposit?->collected_amount ?? 0) }} / {{ money($booking->security_deposit) }}</span>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="form-label">Handover Date &amp; Time *</label><input type="datetime-local" name="handover_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="form-input"></div>
        <div><label class="form-label">Starting Mileage (km) *</label><input type="number" name="starting_mileage" value="{{ $booking->vehicle->current_mileage }}" required class="form-input"></div>
        <div><label class="form-label">Fuel Level *</label><select name="fuel_level" class="form-input"><option value="full">Full</option><option value="three_quarter">3/4</option><option value="half">Half</option><option value="quarter">1/4</option><option value="empty">Empty</option></select></div>
        <div><label class="form-label">Overall Condition *</label><select name="overall_condition" class="form-input"><option value="excellent">Excellent</option><option value="good" selected>Good</option><option value="fair">Fair</option><option value="poor">Poor</option></select></div>
    </div>
    <div>
        <label class="form-label">Accessories Checklist</label>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
            @foreach(['spare_wheel'=>'Spare Wheel','jack'=>'Jack & Handle','toolkit'=>'Toolkit','first_aid'=>'First Aid Kit','fire_extinguisher'=>'Fire Extinguisher','mats'=>'Floor Mats','documents'=>'Insurance/Rev. Licence','triangle'=>'Warning Triangle'] as $k => $lbl)
                <label class="flex items-center gap-2 rounded border p-2"><input type="checkbox" name="accessories[{{ $k }}]" value="1" checked>{{ $lbl }}</label>
            @endforeach
        </div>
    </div>
    <div><label class="form-label">Existing Damages / Scratches Notes</label><textarea name="existing_damages_notes" rows="3" class="form-input" placeholder="Record any pre-existing marks, dents, or scratches..."></textarea></div>
    <div><label class="form-label">Handover Photos</label><input type="file" name="photos[]" multiple accept="image/*" class="form-input"></div>
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="form-label">Customer Signature (Typed)</label><input name="customer_signature" class="form-input"></div>
        <div><label class="form-label">Officer Signature (Typed)</label><input name="staff_signature" value="{{ auth()->user()->name }}" class="form-input"></div>
    </div>
    <div class="space-y-2 text-sm border-t pt-4">
        <label class="flex items-center gap-2"><input type="checkbox" name="documents_verified" value="1" required> I verified the customer's original NIC/Passport &amp; Driving Licence.</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="payment_verified" value="1"> Required advance payment / security deposit confirmed.</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="customer_acknowledged" value="1" required> Customer acknowledged vehicle condition, mileage, and fuel level.</label>
    </div>
    <button type="submit" class="btn-accent px-6 py-2.5">Complete Handover &amp; Release Vehicle</button>
</form>
@endsection
