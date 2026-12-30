@extends('layouts.app')
@section('title', $vehicle->name)
@section('content')
@php
    $currency = currency_code();
    $pickupCarbon = \Carbon\Carbon::parse($pickupAt);
    $returnCarbon = \Carbon\Carbon::parse($returnAt);
    $galleryUrls = collect([$vehicle->image_url])
        ->merge($vehicle->images->pluck('url'))
        ->filter()
        ->unique()
        ->values();
    $timeSlots = [];
    for ($h = 6; $h <= 23; $h++) {
        $timeSlots[] = sprintf('%02d:00', $h);
        $timeSlots[] = sprintf('%02d:30', $h);
    }
@endphp

<!-- Compact Charcoal Detail Header Banner -->
<section class="bg-[#181D23] text-white py-8">
    <div class="w-full px-4 sm:px-6 lg:px-10 flex flex-wrap items-end justify-between gap-4">
        <div>
            <nav class="text-[12px] text-slate-400">
                <a href="{{ route('home') }}" class="hover:text-white">Home</a>
                <span class="mx-1.5">/</span>
                <a href="{{ route('fleet.index') }}" class="hover:text-white">Rentals</a>
                <span class="mx-1.5">/</span>
                <span class="text-white font-medium">{{ $vehicle->name }}</span>
            </nav>
            <h1 class="mt-2 text-[28px] sm:text-[34px] font-extrabold tracking-tight leading-tight">{{ $vehicle->name }}</h1>
            <p class="mt-1 text-[13px] text-slate-300">{{ $vehicle->brand }} {{ $vehicle->model }} • {{ $vehicle->year }} • {{ $vehicle->branch->name }}</p>
        </div>
        <div class="flex items-center gap-3">
            <x-status-badge :status="$vehicle->status" />
            <div class="text-right">
                <p class="text-[22px] font-extrabold text-white tabular-nums leading-none">{{ money($vehicle->daily_rate) }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">per day • Deposit {{ money($vehicle->security_deposit) }}</p>
            </div>
        </div>
    </div>
</section>

<!-- 2-Column Full-Width Detail Layout (Every Rento Vehicle Detail Feature in Car365 Charcoal Theme) -->
<div class="w-full px-4 py-8 sm:px-6 lg:px-10 space-y-12">
    <div class="grid gap-8 lg:grid-cols-12 items-start">
        <!-- Left: Image Carousel Gallery, Specs, Features & Reviews -->
        <div class="lg:col-span-7 space-y-6"
             x-data="{
                 images: @js($galleryUrls),
                 idx: 0,
                 prev() { this.idx = (this.idx - 1 + this.images.length) % this.images.length; },
                 next() { this.idx = (this.idx + 1) % this.images.length; }
             }">
            <div class="card overflow-hidden">
                <div class="relative aspect-[16/10] bg-[#F4F5F7] overflow-hidden">
                    <img :src="images[idx]" alt="{{ $vehicle->name }}" fetchpriority="high" class="h-full w-full object-cover object-center">
                    <template x-if="images.length > 1">
                        <div>
                            <button type="button" @click="prev()" class="absolute left-3.5 top-1/2 -translate-y-1/2 flex h-9 w-9 items-center justify-center rounded-full border border-[#E5E7EB] bg-white/95 text-[#181D23] shadow-sm hover:bg-[#181D23] hover:text-white transition cursor-pointer" aria-label="Previous photo">‹</button>
                            <button type="button" @click="next()" class="absolute right-3.5 top-1/2 -translate-y-1/2 flex h-9 w-9 items-center justify-center rounded-full border border-[#E5E7EB] bg-white/95 text-[#181D23] shadow-sm hover:bg-[#181D23] hover:text-white transition cursor-pointer" aria-label="Next photo">›</button>
                        </div>
                    </template>
                </div>
                <div class="px-4 py-2 bg-[#F9FAFB] border-t border-[#E5E7EB] text-[11.5px] text-[#667085] flex items-center justify-between">
                    <span>{{ $vehicle->brand }} {{ $vehicle->model }} ({{ $vehicle->year }})</span>
                    <span>Representative model photograph</span>
                </div>
                @if($galleryUrls->count() > 1)
                    <div class="grid grid-cols-4 gap-2.5 p-3.5 bg-white border-t border-[#E5E7EB]">
                        <template x-for="(src, i) in images" :key="i">
                            <button type="button" @click="idx = i"
                                    :class="idx === i ? 'border-[#181D23] ring-2 ring-[#181D23]/15' : 'border-[#E5E7EB]'"
                                    class="h-20 w-full rounded-lg border bg-[#F4F5F7] overflow-hidden cursor-pointer transition">
                                <img :src="src" alt="{{ $vehicle->name }}" loading="lazy" class="h-full w-full object-cover">
                            </button>
                        </template>
                    </div>
                @endif
            </div>

            <div class="card p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-[#F1F3F5]">
                    <h2 class="text-[17px] font-bold text-[#181D23]">Vehicle Specifications</h2>
                    <span class="rounded-full bg-[#F4F5F7] border border-[#E5E7EB] px-3 py-0.5 text-[11.5px] font-semibold text-[#343D48]">{{ $vehicle->category->name }}</span>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach([
                        ['Transmission', ucfirst($vehicle->transmission)],
                        ['Fuel Type', ucfirst($vehicle->fuel_type)],
                        ['Capacity', $vehicle->seats . ' Passengers'],
                        ['Color', $vehicle->color],
                        ['Included Km', $vehicle->included_mileage_per_day . ' km/day'],
                        ['Extra Km Rate', money($vehicle->extra_km_rate)],
                        ['Weekly Rate', money($vehicle->weekly_rate ?: $vehicle->daily_rate * 6.3)],
                        ['Monthly Rate', money($vehicle->monthly_rate ?: $vehicle->daily_rate * 24)],
                    ] as [$k, $val])
                        <div class="rounded-xl bg-[#F9FAFB] p-3.5 border border-[#E5E7EB]">
                            <p class="text-[10.5px] font-semibold uppercase tracking-wider text-[#667085]">{{ $k }}</p>
                            <p class="text-[13px] font-bold text-[#181D23] mt-1 tabular-nums">{{ $val }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6 pt-5 border-t border-[#F1F3F5]">
                    <h3 class="text-[14.5px] font-bold text-[#181D23] mb-3">Included Features &amp; Equipment</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach($vehicle->features_list as $feat)
                            <span class="rounded-full bg-[#ECFDF5] border border-[#059669]/20 px-3 py-1 text-[12px] font-medium text-[#059669]">✓ {{ $feat }}</span>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Upcoming Availability Calendar & Rental Terms -->
            <div class="grid gap-5 md:grid-cols-2">
                <div class="card p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-[15px] font-bold text-[#181D23]">Availability Calendar</h3>
                        <span class="rounded-md bg-[#ECFDF5] px-2 py-0.5 text-[11px] font-semibold text-[#059669]">Live Schedule</span>
                    </div>
                    @if(isset($upcomingBlocks) && $upcomingBlocks->count())
                        <p class="text-[12px] text-[#667085]">Reserved date windows (all other dates are open):</p>
                        <ul class="divide-y divide-[#F1F3F5] text-[12px]">
                            @foreach($upcomingBlocks as $blk)
                                <li class="py-2 flex items-center justify-between gap-2">
                                    <span class="font-medium text-[#181D23] tabular-nums">{{ $blk->pickup_at->format('d M Y') }} → {{ $blk->return_at->format('d M Y') }}</span>
                                    <x-status-badge :status="$blk->status" />
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-[13px] text-[#059669] bg-[#ECFDF5] border border-[#059669]/20 rounded-lg p-3">No upcoming reserved blocks — open for immediate date selection.</p>
                    @endif
                </div>

                <div class="card p-5 space-y-2.5 text-[12.5px] text-[#475467]">
                    <h3 class="text-[15px] font-bold text-[#181D23]">Rental Terms</h3>
                    <p>• <strong>Included Mileage:</strong> {{ $vehicle->included_mileage_per_day }} km/day (extra km at {{ money($vehicle->extra_km_rate) }}).</p>
                    <p>• <strong>Security Deposit:</strong> {{ money($vehicle->security_deposit) }} held separately and refunded after inspection.</p>
                    <p>• <strong>Cancellation:</strong> {{ setting('cancellation_policy', 'Free cancellation up to 48 hours before scheduled pickup.') }}</p>
                    <a href="{{ route('pages.terms') }}" class="inline-flex pt-1 text-[12px] font-semibold text-[#181D23] hover:text-[#2563EB]">Read Full Rental Policy →</a>
                </div>
            </div>

            @if($vehicle->reviews->count())
                <div class="card p-6">
                    <h2 class="text-[16px] font-bold text-[#181D23] mb-4">Customer Reviews</h2>
                    <div class="space-y-4">
                        @foreach($vehicle->reviews as $rev)
                            <div class="border-b border-[#F1F3F5] pb-3.5 last:border-0 last:pb-0">
                                <div class="flex items-center justify-between">
                                    <span class="text-[13.5px] font-semibold text-[#181D23]">{{ $rev->customer->full_name }}</span>
                                    <span class="rounded-full bg-[#ECFDF5] px-2 py-0.5 text-[11px] font-semibold text-[#059669]">{{ $rev->rating }} / 5</span>
                                </div>
                                <p class="mt-1.5 text-[13.5px] text-[#475467]">{{ $rev->comment }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Right: Complete Quick Inquiry & Live Quote Calculator (Dates + 30m Times + Locations w/ Surcharges + Permit + Promo Code + Cost Breakdown) -->
        <div class="lg:col-span-5">
            <div class="card overflow-hidden sticky top-20 shadow-[0_10px_30px_rgba(24,29,35,0.08)]" x-data="{
                pickup_date: '{{ $pickupCarbon->format('Y-m-d') }}',
                pickup_time: '{{ $pickupCarbon->format('H:00') }}',
                return_date: '{{ $returnCarbon->format('Y-m-d') }}',
                return_time: '{{ $returnCarbon->format('H:00') }}',
                pickup_location_key: 'colombo_branch',
                dropoff_location_key: 'colombo_branch',
                rental_type: 'self_drive',
                needs_permit: false,
                promo_code: '',
                applied_promo: '',
                addons: [],
                loading: false,
                available: true,
                conflict: '',
                quote: null,
                get pickup_at() { return `${this.pickup_date}T${this.pickup_time}`; },
                get return_at() { return `${this.return_date}T${this.return_time}`; },
                async applyPromo() {
                    this.applied_promo = this.promo_code.trim().toUpperCase();
                    await this.refresh();
                },
                async refresh() {
                    this.loading = true;
                    try {
                        const res = await fetch('{{ route('api.quote') }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                            body: JSON.stringify({
                                vehicle_id: {{ $vehicle->id }},
                                pickup_at: this.pickup_at,
                                return_at: this.return_at,
                                rental_type: this.rental_type,
                                pickup_location_key: this.pickup_location_key,
                                dropoff_location_key: this.dropoff_location_key,
                                needs_permit: this.needs_permit && this.rental_type === 'self_drive',
                                promo_code: this.applied_promo,
                                addons: this.addons
                            })
                        });
                        if (res.ok) {
                            const data = await res.json();
                            this.available = data.available;
                            this.conflict = data.conflict || '';
                            this.quote = data;
                        } else {
                            this.available = false;
                            this.conflict = 'Return date & time must be after pickup date & time.';
                            this.quote = null;
                        }
                    } catch(e) {}
                    this.loading = false;
                }
            }" x-init="refresh()">
                <!-- Charcoal Header Bar -->
                <div class="bg-[#181D23] px-6 py-4 text-white flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Quick Booking &amp; Live Quote</p>
                        <p class="text-[20px] font-extrabold tabular-nums leading-tight mt-0.5">{{ money($vehicle->daily_rate) }} <span class="text-[12px] font-normal text-slate-400">/ day</span></p>
                    </div>
                    <span class="rounded-full bg-white/10 px-3 py-1 text-[11.5px] font-medium text-slate-200">Deposit {{ money($vehicle->security_deposit) }}</span>
                </div>

                <form method="GET" action="{{ route('booking.checkout', $vehicle) }}" class="p-6 space-y-4 bg-white">
                    <input type="hidden" name="pickup_at" :value="pickup_at">
                    <input type="hidden" name="return_at" :value="return_at">
                    <input type="hidden" name="needs_permit" :value="needs_permit && rental_type === 'self_drive' ? 1 : 0">
                    <input type="hidden" name="promo_code" :value="applied_promo">

                    <!-- Pick-up Date + 30-min Time -->
                    <div class="grid gap-3 grid-cols-2">
                        <div>
                            <label class="form-label text-[12px]">Pick-up Date</label>
                            <input type="date" x-model="pickup_date" @change="refresh()" required class="form-input h-9">
                        </div>
                        <div>
                            <label class="form-label text-[12px]">Pick-up Time</label>
                            <select x-model="pickup_time" @change="refresh()" class="form-input h-9">
                                @foreach($timeSlots as $ts)
                                    <option value="{{ $ts }}">{{ $ts }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Return Date + 30-min Time -->
                    <div class="grid gap-3 grid-cols-2">
                        <div>
                            <label class="form-label text-[12px]">Return Date</label>
                            <input type="date" x-model="return_date" @change="refresh()" required class="form-input h-9">
                        </div>
                        <div>
                            <label class="form-label text-[12px]">Return Time</label>
                            <select x-model="return_time" @change="refresh()" class="form-input h-9">
                                @foreach($timeSlots as $ts)
                                    <option value="{{ $ts }}">{{ $ts }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Pickup & Drop-off Locations with Transparent Surcharges -->
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="form-label text-[12px]">Pickup Location</label>
                            <select name="pickup_location_key" x-model="pickup_location_key" @change="refresh()" class="form-input h-9 text-[12px]">
                                @foreach($deliveryLocations as $key => $loc)
                                    <option value="{{ $key }}">{{ $loc['label'] }} {{ $loc['fee'] > 0 ? '(+' . $currency . ' ' . number_format($loc['fee'], 0) . ')' : '(Free)' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label text-[12px]">Drop-off Location</label>
                            <select name="dropoff_location_key" x-model="dropoff_location_key" @change="refresh()" class="form-input h-9 text-[12px]">
                                @foreach($deliveryLocations as $key => $loc)
                                    <option value="{{ $key }}">{{ $loc['label'] }} {{ $loc['fee'] > 0 ? '(+' . $currency . ' ' . number_format($loc['fee'], 0) . ')' : '(Free)' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Driver Mode -->
                    <div>
                        <label class="form-label text-[12px]">Driver Option</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="rental_type = 'self_drive'; refresh()"
                                    :class="rental_type === 'self_drive' ? 'border-[#181D23] bg-[#181D23] text-white font-semibold' : 'border-[#E5E7EB] bg-[#F9FAFB] text-[#343D48]'"
                                    class="rounded-xl border py-2 text-[12.5px] transition cursor-pointer">Self-Drive</button>
                            <button type="button" @click="rental_type = 'chauffeur'; needs_permit = false; refresh()"
                                    :class="rental_type === 'chauffeur' ? 'border-[#181D23] bg-[#181D23] text-white font-semibold' : 'border-[#E5E7EB] bg-[#F9FAFB] text-[#343D48]'"
                                    class="rounded-xl border py-2 text-[12.5px] transition cursor-pointer">With Chauffeur</button>
                        </div>
                        <input type="hidden" name="rental_type" :value="rental_type">
                    </div>

                    <!-- Driving Permit / IDP Check Toggle (Rento Feature) -->
                    <div x-show="rental_type === 'self_drive'" class="rounded-xl border border-[#E5E7EB] bg-[#F9FAFB] p-3.5 space-y-2">
                        <p class="text-[12px] font-semibold text-[#181D23]">Do you hold a valid Sri Lanka / International Driving Permit?</p>
                        <div class="grid grid-cols-2 gap-2 text-[12px]">
                            <button type="button" @click="needs_permit = false; refresh()"
                                    :class="!needs_permit ? 'border-[#181D23] bg-white font-semibold text-[#181D23] ring-1 ring-[#181D23]' : 'border-[#E5E7EB] bg-transparent text-[#667085]'"
                                    class="rounded-lg border px-2.5 py-1.5 text-left transition cursor-pointer">Yes, I have one</button>
                            <button type="button" @click="needs_permit = true; refresh()"
                                    :class="needs_permit ? 'border-[#181D23] bg-white font-semibold text-[#181D23] ring-1 ring-[#181D23]' : 'border-[#E5E7EB] bg-transparent text-[#667085]'"
                                    class="rounded-lg border px-2.5 py-1.5 text-left transition cursor-pointer">No, add Permit (+{{ $currency }} {{ number_format($permitFee, 0) }})</button>
                        </div>
                    </div>

                    <!-- Optional Add-ons -->
                    <div>
                        <label class="form-label text-[12px]">Optional Add-ons</label>
                        <div class="space-y-1.5">
                            @foreach($addons as $a)
                                <label class="flex items-center justify-between rounded-xl border border-[#E5E7EB] px-3 py-2 text-[12px] hover:bg-[#F9FAFB] cursor-pointer">
                                    <span class="flex items-center gap-2">
                                        <input type="checkbox" name="addons[]" value="{{ $a->id }}" x-model="addons" @change="refresh()" class="rounded border-[#D1D5DB] text-[#181D23]">
                                        <span class="font-medium text-[#343D48]">{{ $a->name }}</span>
                                    </span>
                                    <span class="font-semibold text-[#181D23] tabular-nums">{{ money($a->price) }} <span class="text-[#9CA3AF]">/{{ $a->pricing_type === 'per_day' ? 'day' : 'trip' }}</span></span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Promo Code Input + Apply (Rento Feature) -->
                    <div>
                        <label class="form-label text-[12px]">Promo Code (Optional)</label>
                        <div class="flex gap-2">
                            <input type="text" x-model="promo_code" placeholder="Try WELCOME10" class="form-input h-9 uppercase text-[12.5px]">
                            <button type="button" @click="applyPromo()" class="btn-secondary h-9 px-4 text-[12.5px] shrink-0">Apply</button>
                        </div>
                        <template x-if="quote && quote.quote && quote.quote.promo_message">
                            <p class="mt-1 text-[11.5px] font-medium"
                               :class="quote.quote.promo_valid ? 'text-[#059669]' : 'text-[#DC2626]'"
                               x-text="quote.quote.promo_message"></p>
                        </template>
                    </div>

                    <!-- Optional Note -->
                    <div>
                        <label class="form-label text-[12px]">Note (Optional)</label>
                        <input type="text" name="special_requests" placeholder="Flight number, hotel address, special request..." class="form-input h-9">
                    </div>

                    <div x-show="conflict" x-cloak class="rounded-xl bg-[#FEF2F2] border border-[#DC2626]/25 p-3 text-[12.5px] text-[#DC2626]" x-text="conflict"></div>

                    <!-- Live Cost Breakdown Table -->
                    <template x-if="quote && quote.quote && quote.formatted && !loading">
                        <div class="rounded-xl bg-[#F9FAFB] p-4 border border-[#E5E7EB] space-y-1.5 text-[12.5px]">
                            <div class="flex justify-between"><span>Base Rental (<span x-text="quote.quote.duration_days"></span> day(s), <span class="capitalize" x-text="quote.quote.rate_tier"></span>)</span><span class="font-semibold tabular-nums" x-text="quote.formatted.rental_amount"></span></div>
                            <div class="flex justify-between" x-show="quote.quote.seasonal_adjustment > 0"><span>Seasonal Adjustment</span><span class="tabular-nums" x-text="quote.formatted.seasonal_adjustment"></span></div>
                            <div class="flex justify-between" x-show="quote.quote.weekend_surcharge > 0"><span>Weekend Surcharge</span><span class="tabular-nums" x-text="quote.formatted.weekend_surcharge"></span></div>
                            <div class="flex justify-between" x-show="quote.quote.driver_charge > 0"><span>Chauffeur Service</span><span class="tabular-nums" x-text="quote.formatted.driver_charge"></span></div>
                            <div class="flex justify-between" x-show="(quote.quote.pickup_location_fee + quote.quote.dropoff_location_fee) > 0"><span>Pickup / Drop-off Delivery Fee</span><span class="tabular-nums" x-text="quote.formatted.delivery_charge"></span></div>
                            <div class="flex justify-between" x-show="quote.quote.permit_fee > 0"><span>Temporary Driving Permit</span><span class="tabular-nums" x-text="quote.formatted.permit_fee"></span></div>
                            <div class="flex justify-between" x-show="quote.quote.addons_total > 0"><span>Add-ons</span><span class="tabular-nums" x-text="quote.formatted.addons_total"></span></div>
                            <div class="flex justify-between text-[#059669]" x-show="quote.quote.long_term_discount > 0"><span>Long-term Discount</span><span class="tabular-nums" x-text="'- ' + quote.formatted.long_term_discount"></span></div>
                            <div class="flex justify-between text-[#059669]" x-show="quote.quote.promo_discount > 0"><span>Promo Code Discount</span><span class="tabular-nums" x-text="'- ' + quote.formatted.promo_discount"></span></div>
                            <div class="flex justify-between" x-show="quote.quote.tax_amount > 0"><span>Tax</span><span class="tabular-nums" x-text="quote.formatted.tax_amount"></span></div>
                            <div class="flex justify-between border-t border-[#E5E7EB] pt-2.5 text-[14.5px] font-extrabold text-[#181D23]"><span>Net Rental Total</span><span class="tabular-nums" x-text="quote.formatted.total_amount"></span></div>
                            <div class="flex justify-between text-[#667085]"><span>Refundable Security Deposit</span><span class="tabular-nums" x-text="quote.formatted.security_deposit"></span></div>
                        </div>
                    </template>

                    <button type="submit" :disabled="!available || loading" class="btn-primary w-full h-11 rounded-xl text-[14px] font-semibold">
                        <span x-show="!loading && available">Proceed to Booking Checkout</span>
                        <span x-show="loading">Calculating live quote...</span>
                        <span x-show="!loading && !available">Not Available for Selected Dates</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Similar Vehicles Row -->
    @if($similar->count())
        <section class="pt-4 border-t border-[#E5E7EB]">
            <div class="mb-5 flex items-center justify-between">
                <h2 class="text-[20px] font-bold text-[#181D23]">Similar Vehicles You May Like</h2>
                <a href="{{ route('fleet.index') }}" class="text-[13px] font-semibold text-[#181D23] hover:text-[#2563EB]">View All Fleet →</a>
            </div>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($similar as $sv)
                    <a href="{{ route('fleet.show', $sv) }}" class="card overflow-hidden hover:border-[#181D23]/40 transition flex flex-col">
                        <div class="aspect-[16/10] bg-[#F4F5F7] overflow-hidden border-b border-[#E5E7EB]">
                            <img src="{{ $sv->image_url }}" alt="{{ $sv->name }}" loading="lazy" class="h-full w-full object-cover">
                        </div>
                        <div class="p-4 flex items-center justify-between gap-2">
                            <div>
                                <p class="text-[14.5px] font-bold text-[#181D23]">{{ $sv->name }}</p>
                                <p class="text-[12px] text-[#667085]">{{ $sv->seats }} Seats • {{ ucfirst($sv->transmission) }}</p>
                            </div>
                            <p class="text-[15px] font-extrabold text-[#181D23] tabular-nums">{{ $currency }} {{ number_format($sv->daily_rate, 0) }}<span class="text-[11px] font-normal text-[#667085]">/day</span></p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
