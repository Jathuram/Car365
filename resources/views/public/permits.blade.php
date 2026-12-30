@extends('layouts.app')
@section('title', 'Sri Lanka Driving Permits')
@section('content')
@php $currency = currency_code(); @endphp

<!-- Charcoal Hero -->
<section class="bg-[#181D23] text-white py-10">
    <div class="w-full px-4 sm:px-6 lg:px-10 flex flex-wrap items-end justify-between gap-6">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/[0.06] px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-slate-300">
                Online Endorsement • Express Airport &amp; Hotel Delivery
            </span>
            <h1 class="mt-3 text-[28px] sm:text-[36px] font-extrabold tracking-tight leading-tight">Sri Lanka Temporary Driving Permit</h1>
            <p class="mt-2 text-[14px] text-slate-300 leading-relaxed">
                International travellers driving in Sri Lanka require a local DMT / AAC endorsement. Submit your passport and home driving licence online before arrival—we handle processing and deliver it straight to BIA Airport or your hotel.
            </p>
        </div>
        <div class="rounded-2xl border border-white/15 bg-white/[0.06] px-5 py-4 text-right shrink-0">
            <p class="text-[11px] uppercase tracking-wider text-slate-400">Standard Permit Fee</p>
            <p class="text-[24px] font-extrabold text-white tabular-nums mt-0.5">{{ money($permitFee) }}</p>
            <p class="text-[11.5px] text-slate-300 mt-0.5">Free BIA Airport &amp; Branch pickup</p>
        </div>
    </div>
</section>

<!-- Main 2-Column Application Wizard + Fee Summary -->
<section class="w-full px-4 py-8 sm:px-6 lg:px-10"
         x-data="{
             deliveryMethod: '{{ old('delivery_method', 'airport_pickup') }}',
             baseFee: {{ (float) $permitFee }},
             deliveryFees: @js($deliveryFees),
             currency: @js($currency),
             get deliveryFee() { return Number(this.deliveryFees[this.deliveryMethod] || 0); },
             get totalFee() { return this.baseFee + this.deliveryFee; },
             fmt(n) { return this.currency + ' ' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
         }">
    <form method="POST" action="{{ route('pages.permits.submit') }}" enctype="multipart/form-data" class="grid gap-8 lg:grid-cols-12 items-start">
        @csrf
        <div class="lg:col-span-8 space-y-6">
            <!-- Step 1: Applicant & Licence Info -->
            <div class="card p-6 space-y-4">
                <div class="flex items-center gap-3 border-b border-[#F1F3F5] pb-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#181D23] text-[12px] font-bold text-white">01</span>
                    <div>
                        <h2 class="text-[16px] font-bold text-[#181D23]">Applicant &amp; Driving Licence Details</h2>
                        <p class="text-[12px] text-[#667085]">Enter details exactly as printed on your passport and driving licence</p>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="form-label">Full Name (as on Passport) *</label>
                        <input name="full_name" value="{{ old('full_name', auth()->user()?->name) }}" required class="form-input" placeholder="e.g., David Henderson">
                    </div>
                    <div>
                        <label class="form-label">Email Address *</label>
                        <input name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" required class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Phone Number *</label>
                        <input name="phone" value="{{ old('phone', auth()->user()?->phone) }}" required class="form-input" placeholder="+44 7700 900123">
                    </div>
                    <div>
                        <label class="form-label">Nationality *</label>
                        <input name="nationality" value="{{ old('nationality') }}" required class="form-input" placeholder="e.g., United Kingdom">
                    </div>
                    <div>
                        <label class="form-label">Passport Number *</label>
                        <input name="passport_number" value="{{ old('passport_number') }}" required class="form-input" placeholder="e.g., GBR982341">
                    </div>
                    <div>
                        <label class="form-label">Home Driving Licence Number *</label>
                        <input name="home_licence_number" value="{{ old('home_licence_number') }}" required class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Licence Issuing Country *</label>
                        <input name="licence_country" value="{{ old('licence_country') }}" required class="form-input" placeholder="e.g., United Kingdom">
                    </div>
                </div>
                <div>
                    <label class="form-label">Vehicle Classes Needed *</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        @foreach(['car' => 'Car / Sedan', 'suv' => 'SUV / 4×4', 'van' => 'Van / MPV', 'motorcycle' => 'Scooter / Moto'] as $val => $lbl)
                            <label class="flex items-center gap-2 rounded-xl border border-[#E5E7EB] bg-[#F9FAFB] px-3 py-2.5 text-[12.5px] font-medium text-[#181D23] cursor-pointer hover:border-[#181D23]">
                                <input type="checkbox" name="vehicle_classes[]" value="{{ $val }}" @checked(in_array($val, old('vehicle_classes', ['car']))) class="rounded border-[#D1D5DB] text-[#181D23]">
                                <span>{{ $lbl }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Step 2: Delivery & Arrival -->
            <div class="card p-6 space-y-4">
                <div class="flex items-center gap-3 border-b border-[#F1F3F5] pb-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#181D23] text-[12px] font-bold text-white">02</span>
                    <div>
                        <h2 class="text-[16px] font-bold text-[#181D23]">Arrival Date &amp; Permit Delivery</h2>
                        <p class="text-[12px] text-[#667085]">Choose how you would like to collect your endorsed driving permit</p>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="form-label">Arrival / Required Date *</label>
                        <input type="date" name="arrival_date" value="{{ old('arrival_date', now()->addDays(3)->toDateString()) }}" required class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Delivery Method *</label>
                        <select name="delivery_method" x-model="deliveryMethod" class="form-input">
                            <option value="airport_pickup">BIA Airport Desk Pickup (Free)</option>
                            <option value="branch_pickup">Colombo / Kandy Branch Pickup (Free)</option>
                            <option value="hotel_delivery">Express Islandwide Hotel Delivery (+{{ money($deliveryFees['hotel_delivery']) }})</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="form-label">Hotel Name / Flight Number / Delivery Address</label>
                        <input name="delivery_address" value="{{ old('delivery_address') }}" class="form-input" placeholder="e.g., Flight UL504 arriving 08:30 AM or Galle Face Hotel, Colombo">
                    </div>
                </div>
            </div>

            <!-- Step 3: Secure Document Uploads -->
            <div class="card p-6 space-y-4">
                <div class="flex items-center gap-3 border-b border-[#F1F3F5] pb-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#181D23] text-[12px] font-bold text-white">03</span>
                    <div>
                        <h2 class="text-[16px] font-bold text-[#181D23]">Upload Verification Documents</h2>
                        <p class="text-[12px] text-[#667085]">Stored securely in private encrypted storage (JPG, PNG, or PDF up to 5 MB)</p>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="form-label">Passport Bio Page Copy</label>
                        <input type="file" name="passport_file" accept=".jpg,.jpeg,.png,.pdf" class="form-input">
                    </div>
                    <div>
                        <label class="form-label">Home Driving Licence / IDP Copy</label>
                        <input type="file" name="licence_file" accept=".jpg,.jpeg,.png,.pdf" class="form-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="form-label">Additional Notes</label>
                        <textarea name="notes" rows="2" class="form-input" placeholder="Any linked Car365 vehicle booking reference or special instructions">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Summary Sidebar -->
        <aside class="lg:col-span-4 lg:sticky lg:top-20 space-y-5">
            <div class="card overflow-hidden shadow-md">
                <div class="bg-[#181D23] px-6 py-4 text-white">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Application Summary</p>
                    <p class="text-[22px] font-extrabold tabular-nums mt-0.5" x-text="fmt(totalFee)"></p>
                </div>
                <div class="p-6 space-y-4 bg-white">
                    <div class="space-y-2 text-[13px]">
                        <div class="flex justify-between"><span class="text-[#475467]">Temporary Permit Endorsement</span><span class="font-semibold tabular-nums" x-text="fmt(baseFee)"></span></div>
                        <div class="flex justify-between"><span class="text-[#475467]">Delivery Fee</span><span class="font-semibold tabular-nums" x-text="deliveryFee > 0 ? fmt(deliveryFee) : 'Free'"></span></div>
                        <div class="flex justify-between border-t border-[#E5E7EB] pt-2.5 text-[15px] font-extrabold text-[#181D23]"><span>Total Payable</span><span class="tabular-nums" x-text="fmt(totalFee)"></span></div>
                    </div>
                    <ul class="space-y-1.5 text-[12px] text-[#475467] border-t border-[#F1F3F5] pt-3">
                        <li>✓ Valid across Sri Lanka for up to 3 months</li>
                        <li>✓ Fast 24–48 hour pre-arrival endorsement</li>
                        <li>✓ Handed over cleanly with your rental keys</li>
                    </ul>
                    <button type="submit" class="btn-primary w-full h-11 rounded-xl text-[14px] font-semibold">Submit Permit Application</button>
                </div>
            </div>

            <div class="card p-5 text-[12.5px] text-[#475467] space-y-2">
                <h3 class="text-[14px] font-bold text-[#181D23]">Already have a booking?</h3>
                <p>You can also request a temporary driving permit directly on any vehicle page during checkout, or combine it here for standalone delivery.</p>
                <a href="{{ route('fleet.index') }}" class="inline-flex font-semibold text-[#181D23] hover:text-[#2563EB]">Browse Self-Drive Fleet →</a>
            </div>
        </aside>
    </form>
</section>
@endsection
