@extends('layouts.app')
@section('title', 'Airport & Islandwide Transfers')
@section('content')
@php
    $currency = currency_code();
    $routesJson = $routes->map(fn($r) => [
        'id' => $r->id,
        'origin' => $r->origin,
        'destination' => $r->destination,
        'distance_km' => $r->distance_km,
        'duration' => $r->estimated_duration,
        'sedan' => (float) $r->sedan_price,
        'suv' => (float) $r->suv_price,
        'van' => (float) $r->van_price,
        'luxury' => (float) $r->luxury_price,
    ])->values();
@endphp

<!-- Charcoal Hero -->
<section class="bg-[#181D23] text-white py-10">
    <div class="w-full px-4 sm:px-6 lg:px-10 flex flex-wrap items-end justify-between gap-6">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/[0.06] px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-slate-300">
                Fixed-Fare Chauffeur Transfers • Flight Tracking Included
            </span>
            <h1 class="mt-3 text-[28px] sm:text-[36px] font-extrabold tracking-tight leading-tight">Airport &amp; Point-to-Point Transfers</h1>
            <p class="mt-2 text-[14px] text-slate-300 leading-relaxed">
                Pre-book reliable, air-conditioned private transfers from Bandaranaike International Airport (BIA), Colombo, Kandy, Galle, Sigiriya, and Ella with transparent fixed fares and uniformed chauffeurs.
            </p>
        </div>
        <div class="text-left sm:text-right">
            <p class="text-[11px] uppercase tracking-wider text-slate-400">24/7 Dispatch Desk</p>
            <p class="text-[18px] font-bold text-white tabular-nums">{{ setting('company_phone') }}</p>
        </div>
    </div>
</section>

<!-- Interactive Route Catalog + Live Transfer Booking Form -->
<section class="w-full px-4 py-8 sm:px-6 lg:px-10"
         x-data="{
             routes: @js($routesJson),
             routeId: '{{ $selectedRouteId }}',
             pickupLocation: @js(old('pickup_location', $routes->firstWhere('id', $selectedRouteId)?->origin ?? 'Bandaranaike Airport (BIA)')),
             dropoffLocation: @js(old('dropoff_location', $routes->firstWhere('id', $selectedRouteId)?->destination ?? 'Colombo City')),
             vehicleClass: '{{ old('vehicle_class', 'sedan') }}',
             currency: @js($currency),
             selectRoute(r) {
                 this.routeId = String(r.id);
                 this.pickupLocation = r.origin;
                 this.dropoffLocation = r.destination;
             },
             get currentRoute() {
                 return this.routes.find(r => String(r.id) === String(this.routeId)) || null;
             },
             get fare() {
                 const r = this.currentRoute;
                 if (r) return Number(r[this.vehicleClass] || r.sedan);
                 return { sedan: 12500, suv: 18500, van: 21000, luxury: 32000 }[this.vehicleClass] || 12500;
             },
             fmt(n) { return this.currency + ' ' + Number(n || 0).toLocaleString(undefined, { maximumFractionDigits: 0 }); }
         }">
    <div class="grid gap-8 lg:grid-cols-12 items-start">
        <!-- Left: Fixed-Fare Popular Routes Table -->
        <div class="lg:col-span-7 space-y-5">
            <div>
                <h2 class="text-[19px] font-bold text-[#181D23]">Popular Fixed-Fare Routes</h2>
                <p class="text-[13px] text-[#667085]">Click any route below to auto-fill your booking form with instant transparent pricing.</p>
            </div>
            <div class="grid gap-3.5 sm:grid-cols-2">
                <template x-for="r in routes" :key="r.id">
                    <button type="button" @click="selectRoute(r)"
                            :class="String(routeId) === String(r.id) ? 'border-[#181D23] ring-2 ring-[#181D23]/12 bg-white' : 'border-[#E5E7EB] bg-white hover:border-[#181D23]/40'"
                            class="rounded-[16px] border p-4 text-left transition cursor-pointer flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px] text-[#667085]">
                                <span x-text="r.distance_km + ' km • ' + r.duration"></span>
                                <span x-show="String(routeId) === String(r.id)" class="rounded-full bg-[#181D23] px-2 py-0.5 text-[10px] font-semibold text-white">Selected</span>
                            </div>
                            <p class="mt-1.5 text-[14.5px] font-bold text-[#181D23]" x-text="r.origin + ' → ' + r.destination"></p>
                        </div>
                        <div class="grid grid-cols-4 gap-1.5 border-t border-[#F1F3F5] pt-2.5 text-[11px]">
                            <div><span class="block text-[#667085]">Sedan</span><strong class="text-[#181D23] tabular-nums" x-text="fmt(r.sedan)"></strong></div>
                            <div><span class="block text-[#667085]">SUV</span><strong class="text-[#181D23] tabular-nums" x-text="fmt(r.suv)"></strong></div>
                            <div><span class="block text-[#667085]">Van</span><strong class="text-[#181D23] tabular-nums" x-text="fmt(r.van)"></strong></div>
                            <div><span class="block text-[#667085]">Luxury</span><strong class="text-[#181D23] tabular-nums" x-text="fmt(r.luxury)"></strong></div>
                        </div>
                    </button>
                </template>
            </div>
        </div>

        <!-- Right: Sticky Transfer Booking Form -->
        <div class="lg:col-span-5 lg:sticky lg:top-20">
            <div class="card overflow-hidden shadow-md">
                <div class="bg-[#181D23] px-6 py-4 text-white flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Book Private Transfer</p>
                        <p class="text-[22px] font-extrabold tabular-nums mt-0.5" x-text="fmt(fare)"></p>
                    </div>
                    <span class="rounded-full bg-white/10 px-3 py-1 text-[11.5px] capitalize text-slate-200" x-text="vehicleClass + ' class'"></span>
                </div>
                <form method="POST" action="{{ route('pages.transfers.submit') }}" class="p-6 space-y-4 bg-white">
                    @csrf
                    <input type="hidden" name="transfer_route_id" :value="routeId">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="form-label">Pickup Location *</label>
                            <input name="pickup_location" x-model="pickupLocation" @input="routeId = ''" required class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Drop-off Location *</label>
                            <input name="dropoff_location" x-model="dropoffLocation" @input="routeId = ''" required class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Pickup Date &amp; Time *</label>
                            <input type="datetime-local" name="pickup_at" value="{{ old('pickup_at', now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i')) }}" required class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Flight Number (Optional)</label>
                            <input name="flight_number" value="{{ old('flight_number') }}" placeholder="e.g., UL 504" class="form-input">
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Select Vehicle Class *</label>
                        <div class="grid grid-cols-4 gap-2">
                            @foreach(['sedan' => ['Sedan', '3 pax'], 'suv' => ['SUV', '4 pax'], 'van' => ['Van', '9 pax'], 'luxury' => ['Luxury', '3 pax']] as $cls => [$lbl, $cap])
                                <button type="button" @click="vehicleClass = '{{ $cls }}'"
                                        :class="vehicleClass === '{{ $cls }}' ? 'border-[#181D23] bg-[#181D23] text-white' : 'border-[#E5E7EB] bg-[#F9FAFB] text-[#181D23] hover:border-[#181D23]'"
                                        class="rounded-xl border p-2.5 text-center transition cursor-pointer">
                                    <span class="block text-[12.5px] font-bold">{{ $lbl }}</span>
                                    <span class="block text-[10.5px] opacity-75">{{ $cap }}</span>
                                </button>
                            @endforeach
                        </div>
                        <input type="hidden" name="vehicle_class" :value="vehicleClass">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="form-label">Passengers *</label><input type="number" name="passengers" min="1" max="16" value="{{ old('passengers', 2) }}" required class="form-input"></div>
                        <div><label class="form-label">Luggage Bags *</label><input type="number" name="luggage" min="0" max="20" value="{{ old('luggage', 2) }}" required class="form-input"></div>
                    </div>

                    <div class="border-t border-[#F1F3F5] pt-3 grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2"><label class="form-label">Full Name *</label><input name="full_name" value="{{ old('full_name', auth()->user()?->name) }}" required class="form-input"></div>
                        <div><label class="form-label">Email *</label><input name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" required class="form-input"></div>
                        <div><label class="form-label">Phone Number *</label><input name="phone" value="{{ old('phone', auth()->user()?->phone) }}" required class="form-input"></div>
                        <div class="sm:col-span-2"><label class="form-label">Special Notes</label><input name="notes" value="{{ old('notes') }}" placeholder="Child seat, hotel lobby name, extra stop..." class="form-input"></div>
                    </div>

                    <button type="submit" class="btn-primary w-full h-11 rounded-xl text-[14px] font-semibold">Confirm Transfer Request</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
