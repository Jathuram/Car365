@extends('layouts.admin')
@section('title', 'New Booking')
@section('header', 'Create Counter / Phone Reservation')
@section('content')
<form method="POST" action="{{ route('admin.bookings.store') }}" class="grid gap-6 lg:grid-cols-12" x-data="{
    vehicle_id: '{{ old('vehicle_id', $vehicles->first()?->id) }}',
    pickup_at: '{{ old('pickup_at', now()->addHour()->format('Y-m-d\TH:i')) }}',
    return_at: '{{ old('return_at', now()->addDays(2)->format('Y-m-d\TH:i')) }}',
    rental_type: '{{ old('rental_type', 'self_drive') }}',
    driver_id: '{{ old('driver_id') }}',
    delivery_charge: 0, collection_charge: 0, discount_amount: 0,
    addons: [],
    quote: null, conflict: '', available: true,
    async checkQuote() {
        if (!this.vehicle_id || !this.pickup_at || !this.return_at) return;
        try {
            const res = await fetch('{{ route('admin.bookings.check-quote') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({
                    vehicle_id: this.vehicle_id, pickup_at: this.pickup_at, return_at: this.return_at,
                    rental_type: this.rental_type, driver_id: this.driver_id || null, addons: this.addons,
                    delivery_charge: this.delivery_charge, collection_charge: this.collection_charge, discount_amount: this.discount_amount
                })
            });
            const data = await res.json();
            this.available = data.available; this.conflict = data.conflict || ''; this.quote = data.quote;
        } catch(e) {}
    }
}" x-init="checkQuote()">
    @csrf
    <div class="lg:col-span-8 card p-6 space-y-5">
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="form-label">Customer *</label>
                <select name="customer_id" required class="form-input">
                    <option value="">Select customer...</option>
                    @foreach($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id')==$c->id)>{{ $c->full_name }} ({{ $c->id_number }} • {{ $c->phone }})</option>@endforeach
                </select>
            </div>
            <div class="sm:col-span-2"><label class="form-label">Vehicle *</label>
                <select name="vehicle_id" x-model="vehicle_id" @change="checkQuote()" required class="form-input">
                    @foreach($vehicles as $v)<option value="{{ $v->id }}">{{ $v->registration_number }} — {{ $v->name }} ({{ money($v->daily_rate) }}/day • {{ ucfirst($v->status) }})</option>@endforeach
                </select>
            </div>
            <div><label class="form-label">Pickup Date &amp; Time *</label><input type="datetime-local" name="pickup_at" x-model="pickup_at" @change="checkQuote()" required class="form-input"></div>
            <div><label class="form-label">Return Date &amp; Time *</label><input type="datetime-local" name="return_at" x-model="return_at" @change="checkQuote()" required class="form-input"></div>
            <div><label class="form-label">Pickup Branch *</label><select name="pickup_branch_id" required class="form-input">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Return Branch *</label><select name="return_branch_id" required class="form-input">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
            <div><label class="form-label">Rental Type *</label><select name="rental_type" x-model="rental_type" @change="checkQuote()" class="form-input"><option value="self_drive">Self-Drive</option><option value="chauffeur">Chauffeur-Driven</option></select></div>
            <div x-show="rental_type === 'chauffeur'" x-cloak><label class="form-label">Assign Driver</label><select name="driver_id" x-model="driver_id" @change="checkQuote()" class="form-input"><option value="">Assign later</option>@foreach($drivers as $d)<option value="{{ $d->id }}">{{ $d->full_name }} ({{ money($d->daily_rate) }}/day)</option>@endforeach</select></div>
            <div><label class="form-label">Source *</label><select name="booking_source" class="form-input"><option value="counter">Walk-in / Counter</option><option value="phone">Phone</option><option value="online">Online</option></select></div>
            <div><label class="form-label">Initial Status *</label><select name="status" class="form-input"><option value="confirmed">Confirmed</option><option value="pending">Pending</option></select></div>
            <div><label class="form-label">Delivery Charge</label><input type="number" step="0.01" name="delivery_charge" x-model="delivery_charge" @input="checkQuote()" class="form-input"></div>
            <div><label class="form-label">Collection Charge</label><input type="number" step="0.01" name="collection_charge" x-model="collection_charge" @input="checkQuote()" class="form-input"></div>
            <div><label class="form-label">Manual Discount</label><input type="number" step="0.01" name="discount_amount" x-model="discount_amount" @input="checkQuote()" class="form-input"></div>
            <div><label class="form-label">Discount Reason</label><input name="discount_reason" class="form-input"></div>
        </div>
        <div>
            <label class="form-label">Add-ons</label>
            <div class="grid sm:grid-cols-3 gap-2">
                @foreach($addons as $a)
                    <label class="flex items-center gap-2 rounded-lg border border-[#E5E7EB] px-3 py-2 text-xs">
                        <input type="checkbox" name="addons[]" value="{{ $a->id }}" x-model="addons" @change="checkQuote()">
                        <span>{{ $a->name }} ({{ money($a->price) }})</span>
                    </label>
                @endforeach
            </div>
        </div>
        <div><label class="form-label">Notes</label><textarea name="notes" rows="2" class="form-input"></textarea></div>
    </div>

    <div class="lg:col-span-4 space-y-4">
        <div class="card p-5 sticky top-20 space-y-3 text-sm">
            <h3 class="font-bold text-[#181D23]">Live Server-Side Quote</h3>
            <div x-show="conflict" x-cloak class="rounded-lg bg-[#FEF2F2] border border-[#DC2626]/25 p-3 text-xs text-[#DC2626]" x-text="conflict"></div>
            <template x-if="quote">
                <div class="space-y-1.5 text-xs">
                    <div class="flex justify-between"><span>Duration</span><strong x-text="quote.duration_days + ' day(s) / ' + quote.duration_hours + ' hr(s)'"></strong></div>
                    <div class="flex justify-between"><span>Base Rental (<span x-text="quote.rate_tier"></span>)</span><span x-text="Number(quote.rental_amount).toFixed(2)"></span></div>
                    <div class="flex justify-between"><span>Seasonal Adj.</span><span x-text="Number(quote.seasonal_adjustment).toFixed(2)"></span></div>
                    <div class="flex justify-between"><span>Weekend Surcharge</span><span x-text="Number(quote.weekend_surcharge).toFixed(2)"></span></div>
                    <div class="flex justify-between"><span>Driver Charge</span><span x-text="Number(quote.driver_charge).toFixed(2)"></span></div>
                    <div class="flex justify-between"><span>Add-ons</span><span x-text="Number(quote.addons_total).toFixed(2)"></span></div>
                    <div class="flex justify-between text-[#059669]"><span>Discounts</span><span x-text="'- ' + (Number(quote.long_term_discount)+Number(quote.discount_amount)).toFixed(2)"></span></div>
                    <div class="flex justify-between"><span>Tax</span><span x-text="Number(quote.tax_amount).toFixed(2)"></span></div>
                    <div class="flex justify-between border-t pt-2 text-base font-extrabold text-[#181D23]"><span>Total ({{ currency_code() }})</span><span x-text="Number(quote.total_amount).toLocaleString(undefined,{minimumFractionDigits:2})"></span></div>
                    <div class="flex justify-between text-[#667085]"><span>Refundable Deposit</span><span x-text="Number(quote.security_deposit).toLocaleString(undefined,{minimumFractionDigits:2})"></span></div>
                </div>
            </template>
            <button type="submit" :disabled="!available" class="btn-accent w-full py-2.5">Create Booking</button>
        </div>
    </div>
</form>
@endsection
