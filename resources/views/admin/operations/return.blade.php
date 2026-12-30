@extends('layouts.admin')
@section('title', 'Vehicle Return')
@section('header', 'Vehicle Return / Check-In — ' . $booking->booking_number)
@section('content')
<form method="POST" action="{{ route('admin.returns.store', $booking) }}" enctype="multipart/form-data" class="card p-6 w-full space-y-5" x-data="{
    returned_at: '{{ now()->format('Y-m-d\TH:i') }}',
    ending_mileage: {{ $startMileage }},
    fuel_charge: 0, damage_charge: 0, other_charges: 0,
    preview: null,
    async calc() {
        try {
            const res = await fetch('{{ route('admin.returns.preview', $booking) }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({
                    returned_at: this.returned_at, ending_mileage: this.ending_mileage,
                    fuel_charge: this.fuel_charge, damage_charge: this.damage_charge, other_charges: this.other_charges
                })
            });
            if (res.ok) this.preview = await res.json();
        } catch(e) {}
    }
}" x-init="calc()">
    @csrf
    <div class="rounded-lg bg-slate-50 p-4 border border-[#E5E7EB] text-xs grid sm:grid-cols-3 gap-2">
        <span><strong>Vehicle:</strong> {{ $booking->vehicle->name }} ({{ $booking->vehicle->registration_number }})</span>
        <span><strong>Starting Mileage:</strong> {{ number_format($startMileage) }} km</span>
        <span><strong>Scheduled Return:</strong> {{ $booking->return_at->format('d M Y H:i') }}</span>
        <span><strong>Allowed Km:</strong> {{ number_format($booking->duration_days * $booking->vehicle->included_mileage_per_day) }} km</span>
        <span><strong>Extra Km Rate:</strong> {{ money($booking->vehicle->extra_km_rate) }}</span>
        <span><strong>Deposit Held:</strong> {{ money($booking->securityDeposit?->available_to_refund ?? 0) }}</span>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="form-label">Actual Return Date &amp; Time *</label><input type="datetime-local" name="returned_at" x-model="returned_at" @change="calc()" required class="form-input"></div>
        <div><label class="form-label">Ending Mileage (km) *</label><input type="number" name="ending_mileage" min="{{ $startMileage }}" x-model="ending_mileage" @input="calc()" required class="form-input"></div>
        <div><label class="form-label">Fuel Level *</label><select name="fuel_level" class="form-input"><option value="full">Full</option><option value="three_quarter">3/4</option><option value="half">Half</option><option value="quarter">1/4</option><option value="empty">Empty</option></select></div>
        <div><label class="form-label">Overall Condition *</label><select name="overall_condition" class="form-input"><option value="excellent">Excellent</option><option value="good" selected>Good</option><option value="fair">Fair</option><option value="poor">Poor</option></select></div>
        <div><label class="form-label">Fuel Shortfall Charge ({{ currency_code() }})</label><input type="number" step="0.01" name="fuel_charge" x-model="fuel_charge" @input="calc()" class="form-input"></div>
        <div><label class="form-label">Damage Charge ({{ currency_code() }})</label><input type="number" step="0.01" name="damage_charge" x-model="damage_charge" @input="calc()" class="form-input"></div>
        <div><label class="form-label">Other Charges ({{ currency_code() }})</label><input type="number" step="0.01" name="other_charges" x-model="other_charges" @input="calc()" class="form-input"></div>
        <div><label class="form-label">Post-Return Vehicle Status *</label><select name="next_vehicle_status" class="form-input"><option value="available">Available for Rent</option><option value="maintenance">Send to Maintenance</option></select></div>
        <div class="sm:col-span-2"><label class="form-label">Deposit Deduction Override (optional — leave blank to auto-deduct charges)</label><input type="number" step="0.01" min="0" max="{{ $booking->securityDeposit?->available_to_refund ?? 0 }}" name="deposit_deducted" class="form-input" placeholder="Auto-calculated from additional charges"></div>
    </div>

    <template x-if="preview">
        <div class="rounded-xl border border-[#E5E7EB] bg-[#F9FAFB] p-4 text-xs grid sm:grid-cols-3 gap-2">
            <div><span class="text-[#667085]">Km Driven / Allowed:</span> <strong x-text="preview.charges.km_driven + ' / ' + preview.charges.allowed_km + ' km'"></strong></div>
            <div><span class="text-[#667085]">Extra Km Fee:</span> <strong x-text="'{{ currency_code() }} ' + Number(preview.charges.extra_km_charge).toFixed(2)"></strong></div>
            <div><span class="text-[#667085]">Late Fee (<span x-text="preview.charges.late_hours"></span> hr):</span> <strong x-text="'{{ currency_code() }} ' + Number(preview.charges.late_return_charge).toFixed(2)"></strong></div>
            <div><span class="text-[#667085]">Total Additional:</span> <strong class="text-[#DC2626]" x-text="'{{ currency_code() }} ' + Number(preview.charges.total_additional_charges).toFixed(2)"></strong></div>
            <div><span class="text-[#667085]">Auto Deposit Deduction:</span> <strong x-text="'{{ currency_code() }} ' + Number(preview.deposit_deducted).toFixed(2)"></strong></div>
            <div><span class="text-[#667085]">Deposit Refundable:</span> <strong class="text-[#059669]" x-text="'{{ currency_code() }} ' + Number(preview.deposit_refundable).toFixed(2)"></strong></div>
        </div>
    </template>

    <div><label class="form-label">New Damages / Inspection Notes</label><textarea name="new_damages_notes" rows="3" class="form-input"></textarea></div>
    <div><label class="form-label">Return Inspection Photos</label><input type="file" name="photos[]" multiple accept="image/*" class="form-input"></div>
    <div><label class="form-label">Settlement Notes</label><input name="notes" class="form-input"></div>
    <button type="submit" class="btn-accent px-6 py-2.5">Complete Return &amp; Generate Final Invoice</button>
</form>
@endsection
