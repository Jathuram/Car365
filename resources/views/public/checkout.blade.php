@extends('layouts.app')
@section('title', 'Booking Checkout')
@section('content')
@php $currency = currency_code(); @endphp
<div class="w-full px-4 py-8 sm:px-6 lg:px-10">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3 border-b border-[#E5E7EB] pb-4">
        <div>
            <h1 class="text-[26px] font-extrabold tracking-tight text-[#181D23]">Complete Your Reservation</h1>
            <p class="text-[13px] text-[#667085]">Review schedule, locations, optional driving permit, promo code, and customer details.</p>
        </div>
        <a href="{{ route('fleet.show', $vehicle) }}" class="btn-secondary rounded-full px-4 h-9 text-[12.5px]">← Back to Vehicle</a>
    </div>

    @if(!$available)
        <div class="mb-6 rounded-xl border border-[#DC2626]/25 bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">{{ $conflict }}</div>
    @endif

    <form method="POST" action="{{ route('booking.submit', $vehicle) }}" class="grid gap-8 lg:grid-cols-12 items-start">
        @csrf
        <div class="lg:col-span-7 space-y-6">
            <div class="card p-6 space-y-4">
                <h2 class="text-[16px] font-bold text-[#181D23]">Rental Schedule, Delivery &amp; Options</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="form-label">Pickup Date &amp; Time *</label>
                        <input type="datetime-local" name="pickup_at" value="{{ old('pickup_at', $pickupAt) }}" required class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Return Date &amp; Time *</label>
                        <input type="datetime-local" name="return_at" value="{{ old('return_at', $returnAt) }}" required class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Pickup Branch *</label>
                        <select name="pickup_branch_id" required class="form-input">
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" @selected(old('pickup_branch_id', request('pickup_branch_id', $vehicle->branch_id)) == $b->id)>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Return Branch *</label>
                        <select name="return_branch_id" required class="form-input">
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" @selected(old('return_branch_id', request('return_branch_id', $vehicle->branch_id)) == $b->id)>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Pickup Delivery Zone</label>
                        <select name="pickup_location_key" class="form-input">
                            @foreach($deliveryLocations as $k => $loc)
                                <option value="{{ $k }}" @selected(old('pickup_location_key', $pickupLocKey) === $k)>{{ $loc['label'] }} {{ $loc['fee'] > 0 ? '(+' . $currency . ' ' . number_format($loc['fee'], 0) . ')' : '(Free)' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Drop-off Collection Zone</label>
                        <select name="dropoff_location_key" class="form-input">
                            @foreach($deliveryLocations as $k => $loc)
                                <option value="{{ $k }}" @selected(old('dropoff_location_key', $dropoffLocKey) === $k)>{{ $loc['label'] }} {{ $loc['fee'] > 0 ? '(+' . $currency . ' ' . number_format($loc['fee'], 0) . ')' : '(Free)' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Rental Type *</label>
                        <select name="rental_type" class="form-input">
                            <option value="self_drive" @selected(old('rental_type', $rentalType) === 'self_drive')>Self-Drive</option>
                            <option value="chauffeur" @selected(old('rental_type', $rentalType) === 'chauffeur')>Chauffeur-Driven</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Promo Code</label>
                        <input name="promo_code" value="{{ old('promo_code', $promoCodeInput) }}" placeholder="e.g., WELCOME10" class="form-input uppercase">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="form-label">Exact Hotel / Flight Delivery Note</label>
                        <input name="pickup_location" value="{{ old('pickup_location') }}" placeholder="e.g., BIA Terminal Arrival Hall or Galle Face Hotel" class="form-input">
                    </div>
                </div>

                <label class="flex items-center gap-2.5 rounded-xl border border-[#E5E7EB] bg-[#F9FAFB] px-3.5 py-2.5 text-[13px] cursor-pointer">
                    <input type="checkbox" name="needs_permit" value="1" @checked(old('needs_permit', $needsPermit)) class="h-4 w-4 rounded border-[#D1D5DB] text-[#181D23]">
                    <span><strong>Add Temporary Sri Lanka Driving Permit</strong> (+{{ money(\App\Http\Controllers\PublicController::PERMIT_FEE) }} for international self-drive visitors)</span>
                </label>

                <div>
                    <label class="form-label">Add-on Services</label>
                    <div class="grid sm:grid-cols-2 gap-2">
                        @foreach($addons as $a)
                            <label class="flex items-center gap-2 rounded-xl border border-[#E5E7EB] px-3 py-2 text-[12.5px] cursor-pointer hover:bg-[#F9FAFB]">
                                <input type="checkbox" name="addons[]" value="{{ $a->id }}" @checked(in_array($a->id, $selectedAddons)) class="rounded border-[#D1D5DB] text-[#181D23]">
                                <span>{{ $a->name }} ({{ money($a->price) }})</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="form-label">Special Requests</label>
                    <textarea name="special_requests" rows="2" class="form-input" placeholder="Flight number, child seat age, etc.">{{ old('special_requests', request('special_requests')) }}</textarea>
                </div>
            </div>

            <div class="card p-6 space-y-4">
                <h2 class="text-[16px] font-bold text-[#181D23]">Customer Details</h2>
                @if($customer)
                    <div class="rounded-xl bg-[#ECFDF5] border border-[#059669]/25 p-4 text-[13.5px] text-[#065F46]">
                        Booking as <strong>{{ $customer->full_name }}</strong> ({{ $customer->email }} • {{ $customer->phone }} • {{ strtoupper($customer->id_type) }}: {{ $customer->id_number }}).
                    </div>
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2"><label class="form-label">Full Name *</label><input name="full_name" value="{{ old('full_name') }}" required class="form-input"></div>
                        <div><label class="form-label">Email *</label><input name="email" type="email" value="{{ old('email') }}" required class="form-input"></div>
                        <div><label class="form-label">Phone Number *</label><input name="phone" value="{{ old('phone') }}" required class="form-input"></div>
                        <div>
                            <label class="form-label">ID Type *</label>
                            <select name="id_type" class="form-input"><option value="nic">NIC</option><option value="passport">Passport</option></select>
                        </div>
                        <div><label class="form-label">NIC / Passport # *</label><input name="id_number" value="{{ old('id_number') }}" required class="form-input"></div>
                        <div class="sm:col-span-2"><label class="form-label">Driving Licence # (Self-Drive)</label><input name="driving_licence_no" value="{{ old('driving_licence_no') }}" class="form-input"></div>
                    </div>
                @endif
            </div>
        </div>

        <div class="lg:col-span-5">
            <div class="card overflow-hidden sticky top-20 shadow-md">
                <div class="bg-[#181D23] px-6 py-4 text-white">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Reservation Summary</p>
                    <p class="text-[20px] font-extrabold tabular-nums mt-0.5">{{ money($quote['total_amount']) }}</p>
                </div>
                <div class="p-6 space-y-4 bg-white">
                    <div class="flex gap-3 items-center border-b border-[#E5E7EB] pb-4">
                        <img src="{{ $vehicle->image_url }}" alt="{{ $vehicle->name }}" class="h-16 w-24 rounded-lg object-cover bg-[#F4F5F7] border border-[#E5E7EB]">
                        <div>
                            <p class="font-bold text-[#181D23]">{{ $vehicle->name }}</p>
                            <p class="text-[12px] text-[#667085]">{{ $vehicle->registration_number }} • {{ $vehicle->category->name }}</p>
                        </div>
                    </div>
                    <div class="space-y-2 text-[13px]">
                        <div class="flex justify-between"><span class="text-[#475467]">Rental ({{ $quote['duration_days'] }} day(s))</span><span class="font-semibold tabular-nums">{{ money($quote['rental_amount']) }}</span></div>
                        @if($quote['seasonal_adjustment'] > 0)<div class="flex justify-between"><span class="text-[#475467]">Seasonal Adjustment</span><span class="tabular-nums">{{ money($quote['seasonal_adjustment']) }}</span></div>@endif
                        @if($quote['weekend_surcharge'] > 0)<div class="flex justify-between"><span class="text-[#475467]">Weekend Surcharge</span><span class="tabular-nums">{{ money($quote['weekend_surcharge']) }}</span></div>@endif
                        @if($quote['driver_charge'] > 0)<div class="flex justify-between"><span class="text-[#475467]">Driver Service</span><span class="tabular-nums">{{ money($quote['driver_charge']) }}</span></div>@endif
                        @if(($pickupFee + $dropoffFee) > 0)<div class="flex justify-between"><span class="text-[#475467]">Pickup / Drop-off Delivery</span><span class="tabular-nums">{{ money($pickupFee + $dropoffFee) }}</span></div>@endif
                        @if($permitFee > 0)<div class="flex justify-between"><span class="text-[#475467]">Temporary Driving Permit</span><span class="tabular-nums">{{ money($permitFee) }}</span></div>@endif
                        @if($quote['addons_total'] > 0)<div class="flex justify-between"><span class="text-[#475467]">Add-ons</span><span class="tabular-nums">{{ money($quote['addons_total']) }}</span></div>@endif
                        @if($quote['long_term_discount'] > 0)<div class="flex justify-between text-[#059669]"><span>Long-term Discount</span><span class="tabular-nums">- {{ money($quote['long_term_discount']) }}</span></div>@endif
                        @if(($promoEval['amount'] ?? 0) > 0)<div class="flex justify-between text-[#059669]"><span>Promo ({{ $promoCodeInput }})</span><span class="tabular-nums">- {{ money($promoEval['amount']) }}</span></div>@endif
                        @if($quote['tax_amount'] > 0)<div class="flex justify-between"><span class="text-[#475467]">Tax</span><span class="tabular-nums">{{ money($quote['tax_amount']) }}</span></div>@endif
                        <div class="flex justify-between border-t border-[#E5E7EB] pt-2.5 text-[15px] font-extrabold text-[#181D23]"><span>Estimated Rental Total</span><span class="tabular-nums">{{ money($quote['total_amount']) }}</span></div>
                        <div class="flex justify-between text-[12px] text-[#667085]"><span>Refundable Security Deposit</span><span class="tabular-nums">{{ money($quote['security_deposit']) }}</span></div>
                    </div>
                    <p class="text-[11.5px] text-[#667085]">Final price is verified server-side. No raw card numbers are stored on this platform. Pay advance or full amount at pickup or via bank transfer.</p>
                    <button type="submit" class="btn-primary w-full h-11 rounded-xl text-[14px] font-semibold" @disabled(!$available)>Confirm Reservation Request</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
